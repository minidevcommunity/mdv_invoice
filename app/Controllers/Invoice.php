<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\FeatureCatalogModel;
use App\Models\InvoiceItemModel;
use App\Models\InvoiceModel;
use App\Models\InvoiceOtherCostModel;
use App\Models\InvoicePaymentModel;
use App\Models\OtherCostCatalogModel;
use App\Models\ProjectModel;
use App\Models\QuotationModel;
use App\Models\StoreBankAccountModel;
use App\Services\DocumentService;

class Invoice extends BaseController
{
    protected InvoiceModel $invoiceModel;
    protected InvoiceItemModel $itemModel;
    protected InvoiceOtherCostModel $otherCostModel;
    protected InvoicePaymentModel $paymentModel;
    protected ClientModel $clientModel;
    protected ProjectModel $projectModel;
    protected QuotationModel $quoteModel;
    protected FeatureCatalogModel $catalogModel;
    protected OtherCostCatalogModel $otherCostCatalogModel;
    protected StoreBankAccountModel $bankModel;
    protected DocumentService $docService;

    public function __construct()
    {
        $this->invoiceModel   = new InvoiceModel();
        $this->itemModel      = new InvoiceItemModel();
        $this->otherCostModel = new InvoiceOtherCostModel();
        $this->paymentModel   = new InvoicePaymentModel();
        $this->clientModel    = new ClientModel();
        $this->projectModel   = new ProjectModel();
        $this->quoteModel     = new QuotationModel();
        $this->catalogModel          = new FeatureCatalogModel();
        $this->otherCostCatalogModel = new OtherCostCatalogModel();
        $this->bankModel             = new StoreBankAccountModel();
        $this->docService     = new DocumentService();
    }

    public function index()
    {
        $search        = trim((string) ($this->request->getGet('q') ?? ''));
        $clientId      = (int) ($this->request->getGet('client_id') ?? 0);
        $status        = trim((string) ($this->request->getGet('status') ?? ''));
        $paymentStatus = trim((string) ($this->request->getGet('payment_status') ?? ''));

        $builder = $this->invoiceModel
            ->select('invoices.*, clients.name AS client_name, projects.name AS project_name, projects.code AS project_code, quotations.quote_number')
            ->join('clients', 'clients.id = invoices.client_id', 'left')
            ->join('projects', 'projects.id = invoices.project_id', 'left')
            ->join('quotations', 'quotations.id = invoices.quotation_id', 'left');

        if ($search !== '') {
            $builder = $builder->groupStart()
                ->like('invoices.invoice_number', $search)
                ->orLike('invoices.title', $search)
                ->orLike('invoices.term_label', $search)
                ->orLike('clients.name', $search)
                ->orLike('projects.name', $search)
            ->groupEnd();
        }
        if ($clientId > 0) {
            $builder = $builder->where('invoices.client_id', $clientId);
        }
        if ($status !== '') {
            $builder = $builder->where('invoices.status', $status);
        }
        if ($paymentStatus !== '') {
            $builder = $builder->where('invoices.payment_status', $paymentStatus);
        }

        $invoices = $builder->orderBy('invoices.id', 'DESC')->findAll();
        $clients  = $this->clientModel->orderBy('name', 'ASC')->findAll();

        $totalTagihan = 0.0;
        $totalPaid    = 0.0;
        foreach ($invoices as $inv) {
            if (($inv['status'] ?? '') !== 'cancelled') {
                $totalTagihan += (float) ($inv['total_amount'] ?? 0);
                $totalPaid    += (float) ($inv['paid_amount'] ?? 0);
            }
        }

        return view('invoice/index', [
            'invoices'              => $invoices,
            'clients'               => $clients,
            'search'                => $search,
            'selectedClient'        => $clientId,
            'selectedStatus'        => $status,
            'selectedPaymentStatus' => $paymentStatus,
            'statuses'              => DocumentService::invoiceStatuses(),
            'paymentStatuses'       => DocumentService::invoicePaymentStatuses(),
            'totalTagihan'          => $totalTagihan,
            'totalPaid'             => $totalPaid,
            'totalBalance'          => max(0.0, $totalTagihan - $totalPaid),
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
            'quotation_id'       => null,
            'invoice_number'     => $this->docService->generateNumber('INV', 'invoices', 'invoice_number'),
            'title'              => '',
            'term_label'         => '',
            'invoice_date'       => date('Y-m-d'),
            'due_date'           => date('Y-m-d', strtotime('+7 days')),
            'status'                => 'draft',
            'payment_status'        => 'unpaid',
            'discount_type'         => 'amount',
            'discount_value'     => 0,
            'tax_enabled'        => 0,
            'tax_percent'        => 11,
            'annual_cost_note'   => '',
            'annual_cost_amount' => 0,
            'bank_account_id'    => $defBank,
            'terms_conditions'   => (string) ($storeCfg['default_invoice_tc'] ?? ''),
            'notes'              => '',
        ];
        $items      = [];
        $otherCosts = [];

        if ($projectId > 0) {
            $proj = $this->projectModel->find($projectId);
            if ($proj) {
                $doc['client_id'] = (int) $proj['client_id'];
                $doc['title']     = 'Invoice ' . $proj['name'];
            }
        }

        if ($copyFrom > 0) {
            $src = $this->invoiceModel->find($copyFrom);
            if ($src) {
                $doc['title']              = $doc['title'] !== '' ? $doc['title'] : (string) ($src['title'] ?? '');
                $doc['term_label']         = (string) ($src['term_label'] ?? '');
                $doc['discount_type']      = (string) ($src['discount_type'] ?? 'amount');
                $doc['discount_value']     = (float) ($src['discount_value'] ?? 0);
                $doc['tax_enabled']        = (int) ($src['tax_enabled'] ?? 0);
                $doc['tax_percent']        = (float) ($src['tax_percent'] ?? 11);
                $doc['annual_cost_note']   = (string) ($src['annual_cost_note'] ?? '');
                $doc['annual_cost_amount'] = (float) ($src['annual_cost_amount'] ?? 0);
                $doc['bank_account_id']    = $src['bank_account_id'] ?? $defBank;
                $doc['terms_conditions']   = (string) ($src['terms_conditions'] ?? $doc['terms_conditions']);
                $doc['notes']              = (string) ($src['notes'] ?? '');
                $items                     = $this->itemModel->getByInvoice($copyFrom);
                $otherCosts                = $this->otherCostModel->getByInvoice($copyFrom);
            }
        }

        return view('invoice/form', $this->buildFormViewData($doc, $items, $otherCosts, false, $copyFrom));
    }

    public function edit(int $id)
    {
        $doc = $this->invoiceModel->find($id);
        if (! $doc) {
            return redirect()->to('/invoice')->with('error', 'Invoice tidak ditemukan.');
        }

        $items      = $this->itemModel->getByInvoice($id);
        $otherCosts = $this->otherCostModel->getByInvoice($id);
        return view('invoice/form', $this->buildFormViewData($doc, $items, $otherCosts, true, 0));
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
            return redirect()->back()->withInput()->with('error', 'Minimal 1 item tagihan atau biaya lainnya wajib diisi.');
        }

        $invDate   = trim((string) $this->request->getPost('invoice_date')) ?: date('Y-m-d');
        $invNumber = trim((string) $this->request->getPost('invoice_number'))
            ?: $this->docService->generateNumber('INV', 'invoices', 'invoice_number', $invDate);

        if ($this->invoiceModel->where('invoice_number', $invNumber)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', "Nomor invoice '{$invNumber}' sudah digunakan.");
        }

        $calc    = $this->calculateFromPost($items, $otherCosts);
        $actorId = (int) (session()->get('user_id') ?: 0);

        $db = \Config\Database::connect();
        $db->transStart();

        $docStatus = $this->normalizeStatus((string) $this->request->getPost('status'));
        $dueDate   = trim((string) $this->request->getPost('due_date')) ?: null;
        $payStatus = DocumentService::computeInvoicePaymentStatus((float) $calc['total_amount'], 0.0, $dueDate, $docStatus);

        $invId = $this->invoiceModel->insert([
            'client_id'             => (int) $project['client_id'],
            'project_id'            => $projectId,
            'quotation_id'          => ((int) $this->request->getPost('quotation_id')) ?: null,
            'invoice_number'        => $invNumber,
            'title'                 => trim((string) $this->request->getPost('title')) ?: ('Invoice ' . $project['name']),
            'term_label'            => trim((string) $this->request->getPost('term_label')) ?: null,
            'invoice_date'          => $invDate,
            'due_date'              => $dueDate,
            'status'                => $docStatus,
            'payment_status'        => $payStatus,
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
            'paid_amount'           => 0,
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
                $it['invoice_id'] = (int) $invId;
            }
            unset($it);
            $this->itemModel->insertBatch($items);
        }

        if (! empty($otherCosts)) {
            foreach ($otherCosts as &$oc) {
                $oc['invoice_id'] = (int) $invId;
            }
            unset($oc);
            $this->otherCostModel->insertBatch($otherCosts);
        }

        $db->transComplete();

        return redirect()->to('/invoice/detail/' . $invId)->with('message', "Invoice {$invNumber} berhasil dibuat.");
    }

    public function update(int $id)
    {
        $existing = $this->invoiceModel->find($id);
        if (! $existing) {
            return redirect()->to('/invoice')->with('error', 'Invoice tidak ditemukan.');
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
            return redirect()->back()->withInput()->with('error', 'Minimal 1 item tagihan atau biaya lainnya wajib diisi.');
        }

        $invNumber = trim((string) $this->request->getPost('invoice_number')) ?: (string) $existing['invoice_number'];
        $dup       = $this->invoiceModel->where('invoice_number', $invNumber)->where('id !=', $id)->countAllResults();
        if ($dup > 0) {
            return redirect()->back()->withInput()->with('error', "Nomor invoice '{$invNumber}' sudah digunakan.");
        }

        $calc    = $this->calculateFromPost($items, $otherCosts);
        $actorId = (int) (session()->get('user_id') ?: 0);

        $db = \Config\Database::connect();
        $db->transStart();

        $docStatus = $this->normalizeStatus((string) $this->request->getPost('status'));
        $dueDate   = trim((string) $this->request->getPost('due_date')) ?: null;
        $payStatus = DocumentService::computeInvoicePaymentStatus(
            (float) $calc['total_amount'],
            (float) ($existing['paid_amount'] ?? 0),
            $dueDate,
            $docStatus
        );

        $this->invoiceModel->update($id, [
            'client_id'             => (int) $project['client_id'],
            'project_id'            => $projectId,
            'invoice_number'        => $invNumber,
            'title'                 => trim((string) $this->request->getPost('title')) ?: ('Invoice ' . $project['name']),
            'term_label'            => trim((string) $this->request->getPost('term_label')) ?: null,
            'invoice_date'          => trim((string) $this->request->getPost('invoice_date')) ?: $existing['invoice_date'],
            'due_date'              => $dueDate,
            'status'                => $docStatus,
            'payment_status'        => $payStatus,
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

        $this->itemModel->where('invoice_id', $id)->delete();
        if (! empty($items)) {
            foreach ($items as &$it) {
                $it['invoice_id'] = $id;
            }
            unset($it);
            $this->itemModel->insertBatch($items);
        }

        $this->otherCostModel->where('invoice_id', $id)->delete();
        if (! empty($otherCosts)) {
            foreach ($otherCosts as &$oc) {
                $oc['invoice_id'] = $id;
            }
            unset($oc);
            $this->otherCostModel->insertBatch($otherCosts);
        }

        $db->transComplete();

        return redirect()->to('/invoice/detail/' . $id)->with('message', "Invoice {$invNumber} berhasil diperbarui.");
    }

    public function detail(int $id)
    {
        $doc = $this->loadFullInvoice($id);
        if (! $doc) {
            return redirect()->to('/invoice')->with('error', 'Invoice tidak ditemukan.');
        }

        $items        = $this->itemModel->getByInvoice($id);
        $groupedItems = DocumentService::groupItemsByCategory($items);
        $otherCosts   = $this->otherCostModel->getByInvoice($id);
        $payments     = $this->paymentModel->getByInvoice($id);
        $bank         = ! empty($doc['bank_account_id']) ? $this->bankModel->find((int) $doc['bank_account_id']) : null;

        return view('invoice/detail', [
            'doc'             => $doc,
            'items'           => $items,
            'groupedItems'    => $groupedItems,
            'otherCosts'      => $otherCosts,
            'payments'        => $payments,
            'bank'            => $bank,
            'banks'           => $this->bankModel->getActiveOrdered(),
            'statuses'        => DocumentService::invoiceStatuses(),
            'paymentStatuses' => DocumentService::invoicePaymentStatuses(),
            'balance'         => max(0.0, (float) $doc['total_amount'] - (float) $doc['paid_amount']),
            'ownerSignUrl'    => base_url('sign/invoice/owner/' . $doc['owner_sign_token']),
            'clientSignUrl'   => base_url('sign/invoice/client/' . $doc['client_sign_token']),
            'storeCfg'        => get_store_settings(),
        ]);
    }

    public function printView(int $id)
    {
        $doc = $this->loadFullInvoice($id);
        if (! $doc) {
            return redirect()->to('/invoice')->with('error', 'Invoice tidak ditemukan.');
        }

        $items        = $this->itemModel->getByInvoice($id);
        $groupedItems = DocumentService::groupItemsByCategory($items);
        $otherCosts   = $this->otherCostModel->getByInvoice($id);
        $payments     = $this->paymentModel->getByInvoice($id);
        $activeBanks  = $this->bankModel->getActiveOrdered();
        $bank         = ! empty($doc['bank_account_id']) ? $this->bankModel->find((int) $doc['bank_account_id']) : null;
        if (! $bank) {
            $bank = $activeBanks[0] ?? null;
        }

        return view('print/document', [
            'docType'      => 'invoice',
            'docTitle'     => 'INVOICE',
            'docNumber'    => $doc['invoice_number'],
            'docDate'      => $doc['invoice_date'],
            'docSecondLbl' => 'Jatuh Tempo',
            'docSecondVal' => $doc['due_date'],
            'doc'          => $doc,
            'groupedItems' => $groupedItems,
            'otherCosts'   => $otherCosts,
            'payments'     => $payments,
            'bank'         => $bank,
            'activeBanks'  => $activeBanks,
            'storeCfg'     => get_store_settings(),
        ]);
    }

    public function updateStatus(int $id)
    {
        $doc = $this->invoiceModel->find($id);
        if (! $doc) {
            return redirect()->to('/invoice')->with('error', 'Invoice tidak ditemukan.');
        }

        $status    = $this->normalizeStatus((string) $this->request->getPost('status'));
        $payStatus = DocumentService::computeInvoicePaymentStatus(
            (float) ($doc['total_amount'] ?? 0),
            (float) ($doc['paid_amount'] ?? 0),
            $doc['due_date'] ?? null,
            $status
        );
        $this->invoiceModel->update($id, [
            'status'         => $status,
            'payment_status' => $payStatus,
            'updated_by'     => (int) (session()->get('user_id') ?: 0) ?: null,
        ]);

        return redirect()->back()->with('message', 'Status dokumen invoice berhasil diperbarui.');
    }

    public function storePayment(int $invoiceId)
    {
        $doc = $this->invoiceModel->find($invoiceId);
        if (! $doc) {
            return redirect()->to('/invoice')->with('error', 'Invoice tidak ditemukan.');
        }

        $amount = max(0.0, (float) unformat_ribuan($this->request->getPost('amount') ?? 0));
        if ($amount <= 0) {
            return redirect()->back()->with('error', 'Nominal pembayaran harus lebih dari 0.');
        }

        $actorId = (int) (session()->get('user_id') ?: 0);
        $this->paymentModel->insert([
            'invoice_id'      => $invoiceId,
            'payment_date'    => trim((string) $this->request->getPost('payment_date')) ?: date('Y-m-d'),
            'amount'          => $amount,
            'payment_method'  => trim((string) $this->request->getPost('payment_method')) ?: 'Transfer Bank',
            'bank_account_id' => ((int) $this->request->getPost('bank_account_id')) ?: null,
            'reference_no'    => trim((string) $this->request->getPost('reference_no')) ?: null,
            'notes'           => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'      => $actorId ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $this->docService->syncInvoicePaidAmount($invoiceId);
        return redirect()->to('/invoice/detail/' . $invoiceId)->with('message', 'Pembayaran berhasil dicatat.');
    }

    public function deletePayment(int $invoiceId, int $paymentId)
    {
        $this->paymentModel->where('id', $paymentId)->where('invoice_id', $invoiceId)->delete();
        $this->docService->syncInvoicePaidAmount($invoiceId);

        return redirect()->to('/invoice/detail/' . $invoiceId)->with('message', 'Catatan pembayaran berhasil dihapus.');
    }

    public function duplicate(int $id)
    {
        return redirect()->to('/invoice/create?copy_from=' . $id);
    }

    public function signInternal(int $id)
    {
        $doc = $this->invoiceModel->find($id);
        if (! $doc) {
            return redirect()->to('/invoice')->with('error', 'Invoice tidak ditemukan.');
        }

        $dataUrl = (string) $this->request->getPost('signature_data');
        $name    = trim((string) $this->request->getPost('signer_name')) ?: (string) (session()->get('name') ?? 'Owner');
        $title   = trim((string) $this->request->getPost('signer_title')) ?: 'Owner / Pimpinan';

        $saved = $this->docService->saveSignatureDataUrl($dataUrl, 'inv_owner_' . $id, $doc['owner_sign_image'] ?? null);
        if (! $saved) {
            return redirect()->back()->with('error', 'Tanda tangan tidak valid atau kosong.');
        }

        $this->invoiceModel->update($id, [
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
        $doc = $this->invoiceModel->find($id);
        if (! $doc || ! in_array($role, ['owner', 'client'], true)) {
            return redirect()->back()->with('error', 'Data tidak valid.');
        }

        $this->docService->deleteSignatureFile($doc[$role . '_sign_image'] ?? null);
        $this->invoiceModel->update($id, [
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
        $doc = $this->invoiceModel->find($id);
        if (! $doc || ! in_array($role, ['owner', 'client'], true)) {
            return redirect()->back()->with('error', 'Data tidak valid.');
        }

        $this->invoiceModel->update($id, [
            $role . '_sign_token' => $this->docService->generateToken(),
        ]);

        return redirect()->back()->with('message', 'Link tanda tangan ' . ucfirst($role) . ' berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $doc = $this->invoiceModel->find($id);
        if (! $doc) {
            return redirect()->to('/invoice')->with('error', 'Invoice tidak ditemukan.');
        }

        $this->docService->deleteSignatureFile($doc['owner_sign_image'] ?? null);
        $this->docService->deleteSignatureFile($doc['client_sign_image'] ?? null);
        $this->paymentModel->where('invoice_id', $id)->delete();
        $this->otherCostModel->where('invoice_id', $id)->delete();
        $this->itemModel->where('invoice_id', $id)->delete();
        $this->invoiceModel->delete($id);

        return redirect()->to('/invoice')->with('message', 'Invoice berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function loadFullInvoice(int $id): ?array
    {
        return $this->invoiceModel
            ->select('invoices.*, clients.name AS client_name, clients.code AS client_code, clients.pic_name AS client_pic, clients.phone AS client_phone, clients.email AS client_email, clients.address AS client_address, projects.name AS project_name, projects.code AS project_code, quotations.quote_number')
            ->join('clients', 'clients.id = invoices.client_id', 'left')
            ->join('projects', 'projects.id = invoices.project_id', 'left')
            ->join('quotations', 'quotations.id = invoices.quotation_id', 'left')
            ->where('invoices.id', $id)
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

        $allInvoices = $this->invoiceModel
            ->select('invoices.id, invoices.invoice_number, invoices.title, clients.name AS client_name, projects.name AS project_name')
            ->join('clients', 'clients.id = invoices.client_id', 'left')
            ->join('projects', 'projects.id = invoices.project_id', 'left')
            ->orderBy('invoices.id', 'DESC')
            ->findAll();

        return [
            'doc'         => $doc,
            'items'       => $items,
            'otherCosts'  => $otherCosts,
            'isEdit'      => $isEdit,
            'copyFrom'    => $copyFrom,
            'projects'    => $projects,
            'allInvoices' => $allInvoices,
            'catalogs'          => $this->catalogModel->where('status', 'active')->orderBy('category', 'ASC')->orderBy('sort_order', 'ASC')->findAll(),
            'otherCostCatalogs' => $this->otherCostCatalogModel->where('status', 'active')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll(),
            'categories'        => $this->catalogModel->getDistinctCategories(),
            'banks'       => $this->bankModel->getActiveOrdered(),
            'statuses'    => DocumentService::invoiceStatuses(),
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
        return array_key_exists($status, DocumentService::invoiceStatuses()) ? $status : 'draft';
    }
}
