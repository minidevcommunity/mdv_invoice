<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\FeatureCatalogModel;
use App\Models\InvoiceItemModel;
use App\Models\InvoiceModel;
use App\Models\InvoiceOtherCostModel;
use App\Models\OtherCostCatalogModel;
use App\Models\ProjectModel;
use App\Models\QuotationItemModel;
use App\Models\QuotationModel;
use App\Models\QuotationOtherCostModel;
use App\Models\StoreBankAccountModel;
use App\Services\DocumentService;

class Quotation extends BaseController
{
    protected QuotationModel $quoteModel;
    protected QuotationItemModel $itemModel;
    protected QuotationOtherCostModel $otherCostModel;
    protected ClientModel $clientModel;
    protected ProjectModel $projectModel;
    protected FeatureCatalogModel $catalogModel;
    protected OtherCostCatalogModel $otherCostCatalogModel;
    protected StoreBankAccountModel $bankModel;
    protected InvoiceModel $invoiceModel;
    protected InvoiceItemModel $invoiceItemModel;
    protected InvoiceOtherCostModel $invoiceOtherCostModel;
    protected DocumentService $docService;

    public function __construct()
    {
        $this->quoteModel            = new QuotationModel();
        $this->itemModel             = new QuotationItemModel();
        $this->otherCostModel        = new QuotationOtherCostModel();
        $this->clientModel           = new ClientModel();
        $this->projectModel          = new ProjectModel();
        $this->catalogModel          = new FeatureCatalogModel();
        $this->otherCostCatalogModel = new OtherCostCatalogModel();
        $this->bankModel             = new StoreBankAccountModel();
        $this->invoiceModel          = new InvoiceModel();
        $this->invoiceItemModel      = new InvoiceItemModel();
        $this->invoiceOtherCostModel = new InvoiceOtherCostModel();
        $this->docService            = new DocumentService();
    }

    public function index()
    {
        $search   = trim((string) ($this->request->getGet('q') ?? ''));
        $clientId = (int) ($this->request->getGet('client_id') ?? 0);
        $status   = trim((string) ($this->request->getGet('status') ?? ''));

        $builder = $this->quoteModel
            ->select('quotations.*, clients.name AS client_name, projects.name AS project_name, projects.code AS project_code')
            ->join('clients', 'clients.id = quotations.client_id', 'left')
            ->join('projects', 'projects.id = quotations.project_id', 'left');

        if ($search !== '') {
            $builder = $builder->groupStart()
                ->like('quotations.quote_number', $search)
                ->orLike('quotations.title', $search)
                ->orLike('clients.name', $search)
                ->orLike('projects.name', $search)
            ->groupEnd();
        }
        if ($clientId > 0) {
            $builder = $builder->where('quotations.client_id', $clientId);
        }
        if ($status !== '') {
            $builder = $builder->where('quotations.status', $status);
        }

        $quotations = $builder->orderBy('quotations.id', 'DESC')->findAll();
        $clients    = $this->clientModel->orderBy('name', 'ASC')->findAll();

        return view('quotation/index', [
            'quotations'     => $quotations,
            'clients'        => $clients,
            'search'         => $search,
            'selectedClient' => $clientId,
            'selectedStatus' => $status,
            'statuses'       => DocumentService::quotationStatuses(),
        ]);
    }

    public function create()
    {
        $projectId = (int) ($this->request->getGet('project_id') ?? 0);
        $copyFrom  = (int) ($this->request->getGet('copy_from') ?? 0);

        $storeCfg = get_store_settings();
        $banks    = $this->bankModel->getActiveOrdered();
        $defBank  = $banks[0]['id'] ?? null;

        $doc = [
            'id'                 => 0,
            'client_id'          => 0,
            'project_id'         => $projectId,
            'quote_number'       => $this->docService->generateNumber('QUO', 'quotations', 'quote_number'),
            'title'              => '',
            'quote_date'         => date('Y-m-d'),
            'valid_until'        => date('Y-m-d', strtotime('+14 days')),
            'status'             => 'draft',
            'discount_type'      => 'amount',
            'discount_value'     => 0,
            'tax_enabled'        => 0,
            'tax_percent'        => 11,
            'annual_cost_note'   => '',
            'annual_cost_amount' => 0,
            'bank_account_id'    => $defBank,
            'terms_conditions'   => (string) ($storeCfg['default_quotation_tc'] ?? ''),
            'notes'              => '',
        ];
        $items      = [];
        $otherCosts = [];

        if ($projectId > 0) {
            $proj = $this->projectModel->find($projectId);
            if ($proj) {
                $doc['client_id'] = (int) $proj['client_id'];
                $doc['title']     = 'Penawaran ' . $proj['name'];
            }
        }

        if ($copyFrom > 0) {
            $src = $this->quoteModel->find($copyFrom);
            if ($src) {
                $doc['title']              = $doc['title'] !== '' ? $doc['title'] : (string) ($src['title'] ?? '');
                $doc['discount_type']      = (string) ($src['discount_type'] ?? 'amount');
                $doc['discount_value']     = (float) ($src['discount_value'] ?? 0);
                $doc['tax_enabled']        = (int) ($src['tax_enabled'] ?? 0);
                $doc['tax_percent']        = (float) ($src['tax_percent'] ?? 11);
                $doc['annual_cost_note']   = (string) ($src['annual_cost_note'] ?? '');
                $doc['annual_cost_amount'] = (float) ($src['annual_cost_amount'] ?? 0);
                $doc['bank_account_id']    = $src['bank_account_id'] ?? $defBank;
                $doc['terms_conditions']   = (string) ($src['terms_conditions'] ?? $doc['terms_conditions']);
                $doc['notes']              = (string) ($src['notes'] ?? '');
                $items                     = $this->itemModel->getByQuotation($copyFrom);
                $otherCosts                = $this->otherCostModel->getByQuotation($copyFrom);
            }
        }

        return view('quotation/form', $this->buildFormViewData($doc, $items, $otherCosts, false, $copyFrom));
    }

    public function edit(int $id)
    {
        $doc = $this->quoteModel->find($id);
        if (! $doc) {
            return redirect()->to('/quotation')->with('error', 'Penawaran tidak ditemukan.');
        }

        $items      = $this->itemModel->getByQuotation($id);
        $otherCosts = $this->otherCostModel->getByQuotation($id);
        return view('quotation/form', $this->buildFormViewData($doc, $items, $otherCosts, true, 0));
    }

    public function store()
    {
        $projectId = (int) $this->request->getPost('project_id');
        $project   = $this->projectModel->find($projectId);
        if (! $project) {
            return redirect()->back()->withInput()->with('error', 'Pilih Project yang valid.');
        }

        $postData   = (array) $this->request->getPost();
        $items      = $this->docService->parseItemsFromPost($postData);
        $otherCosts = $this->docService->parseOtherCostsFromPost($postData);
        if (empty($items) && empty($otherCosts)) {
            return redirect()->back()->withInput()->with('error', 'Minimal 1 item fitur / layanan atau biaya lainnya wajib diisi.');
        }

        $quoteDate   = trim((string) $this->request->getPost('quote_date')) ?: date('Y-m-d');
        $quoteNumber = trim((string) $this->request->getPost('quote_number'))
            ?: $this->docService->generateNumber('QUO', 'quotations', 'quote_number', $quoteDate);

        if ($this->quoteModel->where('quote_number', $quoteNumber)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', "Nomor penawaran '{$quoteNumber}' sudah digunakan.");
        }

        $calc    = $this->calculateFromPost($items, $otherCosts);
        $actorId = (int) (session()->get('user_id') ?: 0);

        $db = \Config\Database::connect();
        $db->transStart();

        $qid = $this->quoteModel->insert([
            'client_id'             => (int) $project['client_id'],
            'project_id'            => $projectId,
            'parent_quote_id'       => null,
            'revision_no'           => 0,
            'quote_number'          => $quoteNumber,
            'title'                 => trim((string) $this->request->getPost('title')) ?: ('Penawaran ' . $project['name']),
            'quote_date'            => $quoteDate,
            'valid_until'           => trim((string) $this->request->getPost('valid_until')) ?: null,
            'status'                => $this->normalizeStatus((string) $this->request->getPost('status')),
            'subtotal'              => $calc['subtotal'],
            'discount_type'         => $calc['discount_type'],
            'discount_value'        => $calc['discount_value'],
            'discount_amount'       => $calc['discount_amount'],
            'tax_enabled'           => $calc['tax_enabled'],
            'tax_percent'           => $calc['tax_percent'],
            'tax_amount'            => $calc['tax_amount'],
            'other_cost_subtotal'   => $calc['other_cost_subtotal'],
            'other_cost_tax_amount' => $calc['other_cost_tax_amount'],
            'other_cost_total'      => $calc['other_cost_total'],
            'total_amount'          => $calc['total_amount'],
            'bank_account_id'       => ((int) $this->request->getPost('bank_account_id')) ?: null,
            'terms_conditions'      => trim((string) $this->request->getPost('terms_conditions')) ?: null,
            'notes'                 => trim((string) $this->request->getPost('notes')) ?: null,
            'owner_sign_token'      => $this->docService->generateToken(),
            'client_sign_token'     => $this->docService->generateToken(),
            'created_by'            => $actorId ?: null,
            'updated_by'            => $actorId ?: null,
        ], true);

        if (! empty($items)) {
            foreach ($items as &$it) {
                $it['quotation_id'] = (int) $qid;
            }
            unset($it);
            $this->itemModel->insertBatch($items);
        }

        if (! empty($otherCosts)) {
            foreach ($otherCosts as &$oc) {
                $oc['quotation_id'] = (int) $qid;
            }
            unset($oc);
            $this->otherCostModel->insertBatch($otherCosts);
        }

        $db->transComplete();

        return redirect()->to('/quotation/detail/' . $qid)->with('message', "Penawaran {$quoteNumber} berhasil dibuat.");
    }

    public function update(int $id)
    {
        $existing = $this->quoteModel->find($id);
        if (! $existing) {
            return redirect()->to('/quotation')->with('error', 'Penawaran tidak ditemukan.');
        }

        $projectId = (int) $this->request->getPost('project_id');
        $project   = $this->projectModel->find($projectId);
        if (! $project) {
            return redirect()->back()->withInput()->with('error', 'Pilih Project yang valid.');
        }

        $postData   = (array) $this->request->getPost();
        $items      = $this->docService->parseItemsFromPost($postData);
        $otherCosts = $this->docService->parseOtherCostsFromPost($postData);
        if (empty($items) && empty($otherCosts)) {
            return redirect()->back()->withInput()->with('error', 'Minimal 1 item fitur / layanan atau biaya lainnya wajib diisi.');
        }

        $quoteNumber = trim((string) $this->request->getPost('quote_number')) ?: (string) $existing['quote_number'];
        $dup         = $this->quoteModel->where('quote_number', $quoteNumber)->where('id !=', $id)->countAllResults();
        if ($dup > 0) {
            return redirect()->back()->withInput()->with('error', "Nomor penawaran '{$quoteNumber}' sudah digunakan.");
        }

        $calc    = $this->calculateFromPost($items, $otherCosts);
        $actorId = (int) (session()->get('user_id') ?: 0);

        $db = \Config\Database::connect();
        $db->transStart();

        $this->quoteModel->update($id, [
            'client_id'             => (int) $project['client_id'],
            'project_id'            => $projectId,
            'quote_number'          => $quoteNumber,
            'title'                 => trim((string) $this->request->getPost('title')) ?: ('Penawaran ' . $project['name']),
            'quote_date'            => trim((string) $this->request->getPost('quote_date')) ?: $existing['quote_date'],
            'valid_until'           => trim((string) $this->request->getPost('valid_until')) ?: null,
            'status'                => $this->normalizeStatus((string) $this->request->getPost('status')),
            'subtotal'              => $calc['subtotal'],
            'discount_type'         => $calc['discount_type'],
            'discount_value'        => $calc['discount_value'],
            'discount_amount'       => $calc['discount_amount'],
            'tax_enabled'           => $calc['tax_enabled'],
            'tax_percent'           => $calc['tax_percent'],
            'tax_amount'            => $calc['tax_amount'],
            'other_cost_subtotal'   => $calc['other_cost_subtotal'],
            'other_cost_tax_amount' => $calc['other_cost_tax_amount'],
            'other_cost_total'      => $calc['other_cost_total'],
            'total_amount'          => $calc['total_amount'],
            'bank_account_id'       => ((int) $this->request->getPost('bank_account_id')) ?: null,
            'terms_conditions'      => trim((string) $this->request->getPost('terms_conditions')) ?: null,
            'notes'                 => trim((string) $this->request->getPost('notes')) ?: null,
            'updated_by'            => $actorId ?: null,
        ]);

        $this->itemModel->where('quotation_id', $id)->delete();
        if (! empty($items)) {
            foreach ($items as &$it) {
                $it['quotation_id'] = $id;
            }
            unset($it);
            $this->itemModel->insertBatch($items);
        }

        $this->otherCostModel->where('quotation_id', $id)->delete();
        if (! empty($otherCosts)) {
            foreach ($otherCosts as &$oc) {
                $oc['quotation_id'] = $id;
            }
            unset($oc);
            $this->otherCostModel->insertBatch($otherCosts);
        }

        $db->transComplete();

        return redirect()->to('/quotation/detail/' . $id)->with('message', "Penawaran {$quoteNumber} berhasil diperbarui.");
    }

    public function detail(int $id)
    {
        $doc = $this->loadFullQuotation($id);
        if (! $doc) {
            return redirect()->to('/quotation')->with('error', 'Penawaran tidak ditemukan.');
        }

        $items        = $this->itemModel->getByQuotation($id);
        $groupedItems = DocumentService::groupItemsByCategory($items);
        $otherCosts   = $this->otherCostModel->getByQuotation($id);

        // Riwayat revisi dalam 1 rantai parent_quote_id
        $rootId    = ! empty($doc['parent_quote_id']) ? (int) $doc['parent_quote_id'] : $id;
        $revisions = $this->quoteModel
            ->groupStart()
                ->where('id', $rootId)
                ->orWhere('parent_quote_id', $rootId)
            ->groupEnd()
            ->orderBy('revision_no', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $linkedInvoices = $this->invoiceModel
            ->where('quotation_id', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        $bank = null;
        if (! empty($doc['bank_account_id'])) {
            $bank = $this->bankModel->find((int) $doc['bank_account_id']);
        }

        return view('quotation/detail', [
            'doc'            => $doc,
            'items'          => $items,
            'groupedItems'   => $groupedItems,
            'otherCosts'     => $otherCosts,
            'revisions'      => $revisions,
            'linkedInvoices' => $linkedInvoices,
            'bank'           => $bank,
            'banks'          => $this->bankModel->getActiveOrdered(),
            'statuses'       => DocumentService::quotationStatuses(),
            'ownerSignUrl'   => base_url('sign/quotation/owner/' . $doc['owner_sign_token']),
            'clientSignUrl'  => base_url('sign/quotation/client/' . $doc['client_sign_token']),
            'storeCfg'       => get_store_settings(),
        ]);
    }

    public function printView(int $id)
    {
        $doc = $this->loadFullQuotation($id);
        if (! $doc) {
            return redirect()->to('/quotation')->with('error', 'Penawaran tidak ditemukan.');
        }

        $items        = $this->itemModel->getByQuotation($id);
        $groupedItems = DocumentService::groupItemsByCategory($items);
        $otherCosts   = $this->otherCostModel->getByQuotation($id);
        $activeBanks  = $this->bankModel->getActiveOrdered();
        $bank         = ! empty($doc['bank_account_id']) ? $this->bankModel->find((int) $doc['bank_account_id']) : null;
        if (! $bank) {
            $bank = $activeBanks[0] ?? null;
        }

        return view('print/document', [
            'docType'      => 'quotation',
            'docTitle'     => 'PENAWARAN HARGA',
            'docNumber'    => $doc['quote_number'],
            'docDate'      => $doc['quote_date'],
            'docSecondLbl' => 'Berlaku Hingga',
            'docSecondVal' => $doc['valid_until'],
            'doc'          => $doc,
            'groupedItems' => $groupedItems,
            'otherCosts'   => $otherCosts,
            'bank'         => $bank,
            'activeBanks'  => $activeBanks,
            'storeCfg'     => get_store_settings(),
        ]);
    }

    public function updateStatus(int $id)
    {
        $doc = $this->quoteModel->find($id);
        if (! $doc) {
            return redirect()->to('/quotation')->with('error', 'Penawaran tidak ditemukan.');
        }

        $status = $this->normalizeStatus((string) $this->request->getPost('status'));
        $this->quoteModel->update($id, [
            'status'     => $status,
            'updated_by' => (int) (session()->get('user_id') ?: 0) ?: null,
        ]);

        return redirect()->back()->with('message', 'Status penawaran berhasil diperbarui.');
    }

    public function revise(int $id)
    {
        $src = $this->quoteModel->find($id);
        if (! $src) {
            return redirect()->to('/quotation')->with('error', 'Penawaran tidak ditemukan.');
        }

        $rootId  = ! empty($src['parent_quote_id']) ? (int) $src['parent_quote_id'] : (int) $src['id'];
        $rootDoc = $this->quoteModel->find($rootId) ?: $src;
        $maxRev  = (int) ($this->quoteModel
            ->selectMax('revision_no')
            ->groupStart()
                ->where('id', $rootId)
                ->orWhere('parent_quote_id', $rootId)
            ->groupEnd()
            ->first()['revision_no'] ?? 0);

        $nextRev   = $maxRev + 1;
        $baseNum   = (string) preg_replace('/-R\d+$/i', '', (string) $rootDoc['quote_number']);
        $newNumber = $baseNum . '-R' . $nextRev;
        $actorId   = (int) (session()->get('user_id') ?: 0);

        $db = \Config\Database::connect();
        $db->transStart();

        // Tandai versi lama sebagai revised bila sebelumnya sent/draft
        if (in_array($src['status'], ['draft', 'sent'], true)) {
            $this->quoteModel->update($id, ['status' => 'revised', 'updated_by' => $actorId ?: null]);
        }

        $newId = $this->quoteModel->insert([
            'client_id'          => $src['client_id'],
            'project_id'         => $src['project_id'],
            'parent_quote_id'    => $rootId,
            'revision_no'        => $nextRev,
            'quote_number'       => $newNumber,
            'title'              => $src['title'],
            'quote_date'         => date('Y-m-d'),
            'valid_until'        => date('Y-m-d', strtotime('+14 days')),
            'status'             => 'draft',
            'subtotal'           => $src['subtotal'],
            'discount_type'      => $src['discount_type'],
            'discount_value'     => $src['discount_value'],
            'discount_amount'    => $src['discount_amount'],
            'tax_enabled'           => $src['tax_enabled'],
            'tax_percent'           => $src['tax_percent'],
            'tax_amount'            => $src['tax_amount'],
            'other_cost_subtotal'   => $src['other_cost_subtotal'] ?? 0,
            'other_cost_tax_amount' => $src['other_cost_tax_amount'] ?? 0,
            'other_cost_total'      => $src['other_cost_total'] ?? 0,
            'total_amount'          => $src['total_amount'],
            'annual_cost_note'      => $src['annual_cost_note'],
            'annual_cost_amount'    => $src['annual_cost_amount'],
            'bank_account_id'       => $src['bank_account_id'],
            'terms_conditions'      => $src['terms_conditions'],
            'notes'                 => $src['notes'],
            'owner_sign_token'      => $this->docService->generateToken(),
            'client_sign_token'     => $this->docService->generateToken(),
            'created_by'            => $actorId ?: null,
            'updated_by'            => $actorId ?: null,
        ], true);

        $srcItems = $this->itemModel->getByQuotation($id);
        if (! empty($srcItems)) {
            $batch = [];
            foreach ($srcItems as $si) {
                unset($si['id']);
                $si['quotation_id'] = (int) $newId;
                $batch[]            = $si;
            }
            $this->itemModel->insertBatch($batch);
        }

        $srcOtherCosts = $this->otherCostModel->getByQuotation($id);
        if (! empty($srcOtherCosts)) {
            $ocBatch = [];
            foreach ($srcOtherCosts as $soc) {
                unset($soc['id']);
                $soc['quotation_id'] = (int) $newId;
                $ocBatch[]           = $soc;
            }
            $this->otherCostModel->insertBatch($ocBatch);
        }

        $db->transComplete();

        return redirect()->to('/quotation/edit/' . $newId)->with('message', "Revisi baru {$newNumber} berhasil dibuat. Silakan ubah rincian & harga.");
    }

    public function duplicate(int $id)
    {
        return redirect()->to('/quotation/create?copy_from=' . $id);
    }

    public function convertToInvoice(int $id)
    {
        $q = $this->quoteModel->find($id);
        if (! $q) {
            return redirect()->to('/quotation')->with('error', 'Penawaran tidak ditemukan.');
        }

        $mode        = (string) $this->request->getPost('mode'); // full | term
        $termLabel   = trim((string) $this->request->getPost('term_label')) ?: 'Termin Pembayaran';
        $termPercent = max(0.0, min(100.0, (float) str_replace(',', '.', (string) ($this->request->getPost('term_percent') ?? 0))));
        $customAmt   = max(0.0, (float) unformat_ribuan($this->request->getPost('custom_amount') ?? 0));
        $invDate     = trim((string) $this->request->getPost('invoice_date')) ?: date('Y-m-d');
        $dueDate     = trim((string) $this->request->getPost('due_date')) ?: date('Y-m-d', strtotime('+7 days'));
        $bankId      = ((int) $this->request->getPost('bank_account_id')) ?: ($q['bank_account_id'] ?? null);

        $storeCfg  = get_store_settings();
        $invNumber = $this->docService->generateNumber('INV', 'invoices', 'invoice_number', $invDate);
        $actorId   = (int) (session()->get('user_id') ?: 0);

        $db = \Config\Database::connect();
        $db->transStart();

        if ($mode === 'term') {
            $baseTotal = (float) ($q['total_amount'] ?? 0);
            $amount    = $customAmt > 0 ? $customAmt : round($baseTotal * ($termPercent / 100.0), 2);
            if ($amount <= 0) {
                return redirect()->back()->with('error', 'Nominal atau persentase termin harus lebih dari 0.');
            }
            $invItems = [
                [
                    'category'    => 'Pembayaran Termin',
                    'name'        => $termLabel . ' — ' . ($q['title'] ?: $q['quote_number']),
                    'description' => 'Berdasarkan Penawaran Harga ' . $q['quote_number'] . ($termPercent > 0 ? ' (' . rtrim(rtrim(number_format($termPercent, 2, '.', ''), '0'), '.') . '%)' : ''),
                    'qty'         => 1,
                    'unit'        => 'Termin',
                    'unit_price'  => $amount,
                    'subtotal'    => $amount,
                    'sort_order'  => 1,
                ],
            ];
            $subtotal       = $amount;
            $discountType   = 'amount';
            $discountValue  = 0;
            $discountAmount = 0;
            $taxEnabled     = 0;
            $taxPercent     = 11;
            $taxAmount      = 0;
            $otherSub       = 0;
            $otherTax       = 0;
            $otherTotal     = 0;
            $invOtherCosts  = [];
            $totalAmount    = $amount;
        } else {
            $termLabel   = 'Tagihan Penuh (100%)';
            $termPercent = 100;
            $srcItems    = $this->itemModel->getByQuotation($id);
            $invItems    = [];
            foreach ($srcItems as $si) {
                unset($si['id'], $si['quotation_id']);
                $invItems[] = $si;
            }
            $srcOtherCosts = $this->otherCostModel->getByQuotation($id);
            $invOtherCosts = [];
            foreach ($srcOtherCosts as $soc) {
                unset($soc['id'], $soc['quotation_id']);
                $invOtherCosts[] = $soc;
            }
            $subtotal       = (float) $q['subtotal'];
            $discountType   = (string) $q['discount_type'];
            $discountValue  = (float) $q['discount_value'];
            $discountAmount = (float) $q['discount_amount'];
            $taxEnabled     = (int) $q['tax_enabled'];
            $taxPercent     = (float) $q['tax_percent'];
            $taxAmount      = (float) $q['tax_amount'];
            $otherSub       = (float) ($q['other_cost_subtotal'] ?? 0);
            $otherTax       = (float) ($q['other_cost_tax_amount'] ?? 0);
            $otherTotal     = (float) ($q['other_cost_total'] ?? 0);
            $totalAmount    = (float) $q['total_amount'];
        }

        $invId = $this->invoiceModel->insert([
            'client_id'             => $q['client_id'],
            'project_id'            => $q['project_id'],
            'quotation_id'          => $id,
            'invoice_number'        => $invNumber,
            'title'                 => $q['title'],
            'term_label'            => $termLabel,
            'term_percent'          => $termPercent > 0 ? $termPercent : null,
            'invoice_date'          => $invDate,
            'due_date'              => $dueDate,
            'status'                => 'draft',
            'payment_status'        => DocumentService::computeInvoicePaymentStatus((float) $totalAmount, 0.0, $dueDate, 'draft'),
            'subtotal'              => $subtotal,
            'discount_type'         => $discountType,
            'discount_value'        => $discountValue,
            'discount_amount'       => $discountAmount,
            'tax_enabled'           => $taxEnabled,
            'tax_percent'           => $taxPercent,
            'tax_amount'            => $taxAmount,
            'other_cost_subtotal'   => $otherSub,
            'other_cost_tax_amount' => $otherTax,
            'other_cost_total'      => $otherTotal,
            'total_amount'          => $totalAmount,
            'paid_amount'           => 0,
            'annual_cost_note'      => $q['annual_cost_note'],
            'annual_cost_amount'    => $q['annual_cost_amount'],
            'bank_account_id'       => $bankId ?: null,
            'terms_conditions'      => trim((string) ($storeCfg['default_invoice_tc'] ?? '')) ?: $q['terms_conditions'],
            'notes'                 => $q['notes'],
            'owner_sign_token'      => $this->docService->generateToken(),
            'client_sign_token'     => $this->docService->generateToken(),
            'created_by'            => $actorId ?: null,
            'updated_by'            => $actorId ?: null,
        ], true);

        if (! empty($invItems)) {
            foreach ($invItems as &$ii) {
                $ii['invoice_id'] = (int) $invId;
            }
            unset($ii);
            $this->invoiceItemModel->insertBatch($invItems);
        }

        if (! empty($invOtherCosts)) {
            foreach ($invOtherCosts as &$ioc) {
                $ioc['invoice_id'] = (int) $invId;
            }
            unset($ioc);
            $this->invoiceOtherCostModel->insertBatch($invOtherCosts);
        }

        $db->transComplete();

        return redirect()->to('/invoice/detail/' . $invId)->with('message', "Invoice {$invNumber} berhasil dibuat dari Penawaran {$q['quote_number']}.");
    }

    public function signInternal(int $id)
    {
        $doc = $this->quoteModel->find($id);
        if (! $doc) {
            return redirect()->to('/quotation')->with('error', 'Penawaran tidak ditemukan.');
        }

        $dataUrl = (string) $this->request->getPost('signature_data');
        $name    = trim((string) $this->request->getPost('signer_name')) ?: (string) (session()->get('name') ?? 'Owner');
        $title   = trim((string) $this->request->getPost('signer_title')) ?: 'Owner / Pimpinan';

        $saved = $this->docService->saveSignatureDataUrl($dataUrl, 'quo_owner_' . $id, $doc['owner_sign_image'] ?? null);
        if (! $saved) {
            return redirect()->back()->with('error', 'Tanda tangan tidak valid atau kosong. Silakan goreskan tanda tangan pada canvas.');
        }

        $this->quoteModel->update($id, [
            'owner_sign_name'  => mb_substr($name, 0, 120),
            'owner_sign_title' => mb_substr($title, 0, 100),
            'owner_sign_image' => $saved,
            'owner_signed_at'  => date('Y-m-d H:i:s'),
            'owner_signed_ip'  => (string) $this->request->getIPAddress(),
        ]);

        return redirect()->back()->with('message', 'Tanda tangan Owner berhasil disimpan.');
    }

    public function resetSignature(int $id, string $role)
    {
        $doc = $this->quoteModel->find($id);
        if (! $doc || ! in_array($role, ['owner', 'client'], true)) {
            return redirect()->back()->with('error', 'Data tidak valid.');
        }

        $this->docService->deleteSignatureFile($doc[$role . '_sign_image'] ?? null);
        $this->quoteModel->update($id, [
            $role . '_sign_name'  => null,
            $role . '_sign_title' => null,
            $role . '_sign_image' => null,
            $role . '_signed_at'  => null,
            $role . '_signed_ip'  => null,
        ]);

        return redirect()->back()->with('message', 'Tanda tangan ' . ucfirst($role) . ' berhasil direset.');
    }

    public function regenerateToken(int $id, string $role)
    {
        $doc = $this->quoteModel->find($id);
        if (! $doc || ! in_array($role, ['owner', 'client'], true)) {
            return redirect()->back()->with('error', 'Data tidak valid.');
        }

        $this->quoteModel->update($id, [
            $role . '_sign_token' => $this->docService->generateToken(),
        ]);

        return redirect()->back()->with('message', 'Link tanda tangan ' . ucfirst($role) . ' berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $doc = $this->quoteModel->find($id);
        if (! $doc) {
            return redirect()->to('/quotation')->with('error', 'Penawaran tidak ditemukan.');
        }

        $this->docService->deleteSignatureFile($doc['owner_sign_image'] ?? null);
        $this->docService->deleteSignatureFile($doc['client_sign_image'] ?? null);
        $this->otherCostModel->where('quotation_id', $id)->delete();
        $this->itemModel->where('quotation_id', $id)->delete();
        $this->quoteModel->delete($id);

        return redirect()->to('/quotation')->with('message', 'Penawaran berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadFullQuotation(int $id): ?array
    {
        return $this->quoteModel
            ->select('quotations.*, clients.name AS client_name, clients.code AS client_code, clients.pic_name AS client_pic, clients.phone AS client_phone, clients.email AS client_email, clients.address AS client_address, projects.name AS project_name, projects.code AS project_code')
            ->join('clients', 'clients.id = quotations.client_id', 'left')
            ->join('projects', 'projects.id = quotations.project_id', 'left')
            ->where('quotations.id', $id)
            ->first();
    }

    /**
     * @param array<string, mixed>       $doc
     * @param list<array<string, mixed>> $items
     * @param list<array<string, mixed>> $otherCosts
     * @return array<string, mixed>
     */
    private function buildFormViewData(array $doc, array $items, array $otherCosts, bool $isEdit, int $copyFrom): array
    {
        $projects = $this->projectModel
            ->select('projects.*, clients.name AS client_name')
            ->join('clients', 'clients.id = projects.client_id', 'left')
            ->orderBy('projects.id', 'DESC')
            ->findAll();

        $allQuotes = $this->quoteModel
            ->select('quotations.id, quotations.quote_number, quotations.title, quotations.total_amount, clients.name AS client_name, projects.name AS project_name')
            ->join('clients', 'clients.id = quotations.client_id', 'left')
            ->join('projects', 'projects.id = quotations.project_id', 'left')
            ->orderBy('quotations.id', 'DESC')
            ->findAll();

        return [
            'doc'        => $doc,
            'items'      => $items,
            'otherCosts' => $otherCosts,
            'isEdit'     => $isEdit,
            'copyFrom'   => $copyFrom,
            'projects'   => $projects,
            'allQuotes'  => $allQuotes,
            'catalogs'          => $this->catalogModel->where('status', 'active')->orderBy('category', 'ASC')->orderBy('sort_order', 'ASC')->findAll(),
            'otherCostCatalogs' => $this->otherCostCatalogModel->where('status', 'active')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll(),
            'categories'        => $this->catalogModel->getDistinctCategories(),
            'banks'      => $this->bankModel->getActiveOrdered(),
            'statuses'   => DocumentService::quotationStatuses(),
        ];
    }

    /**
     * @param list<array<string, mixed>> $items
     * @param list<array<string, mixed>> $otherCosts
     * @return array<string, mixed>
     */
    private function calculateFromPost(array $items, array $otherCosts = []): array
    {
        $discType = (string) ($this->request->getPost('discount_type') ?? 'amount');
        $discVal  = $discType === 'percent'
            ? (float) str_replace(',', '.', (string) ($this->request->getPost('discount_value') ?? 0))
            : (float) unformat_ribuan($this->request->getPost('discount_value') ?? 0);
        $taxOn    = $this->request->getPost('tax_enabled') === '1';
        $taxPct   = (float) str_replace(',', '.', (string) ($this->request->getPost('tax_percent') ?? 11));

        return $this->docService->calculateTotals($items, $discType, $discVal, $taxOn, $taxPct, $otherCosts);
    }

    private function normalizeStatus(string $status): string
    {
        return array_key_exists($status, DocumentService::quotationStatuses()) ? $status : 'draft';
    }
}
