<?php

namespace App\Controllers;

use App\Models\InvoiceItemModel;
use App\Models\InvoiceModel;
use App\Models\InvoiceOtherCostModel;
use App\Models\QuotationItemModel;
use App\Models\QuotationModel;
use App\Models\QuotationOtherCostModel;
use App\Services\DocumentService;

/**
 * Controller Publik Tanda Tangan Online (Tanpa Login, Token Unik per Slot Owner/Client)
 */
class Signature extends BaseController
{
    protected DocumentService $docService;

    public function __construct()
    {
        $this->docService = new DocumentService();
    }

    public function show(string $docType, string $role, string $token)
    {
        $ctx = $this->resolveDocument($docType, $role, $token);
        if (! $ctx) {
            return view('signature/not_found');
        }

        $doc          = $ctx['doc'];
        $items        = $ctx['items'];
        $groupedItems = DocumentService::groupItemsByCategory($items);

        return view('signature/sign', [
            'docType'      => $docType,
            'docTitle'     => $docType === 'quotation' ? 'Penawaran Harga' : 'Invoice',
            'docNumber'    => $docType === 'quotation' ? $doc['quote_number'] : $doc['invoice_number'],
            'docDate'      => $docType === 'quotation' ? $doc['quote_date'] : $doc['invoice_date'],
            'role'         => $role,
            'roleLabel'    => $role === 'owner' ? 'Owner / Pihak Perusahaan' : 'Client / Klien',
            'token'        => $token,
            'doc'          => $doc,
            'groupedItems' => $groupedItems,
            'otherCosts'   => $ctx['otherCosts'],
            'storeCfg'     => get_store_settings(),
            'isSigned'     => ! empty($doc[$role . '_signed_at']),
            'submitUrl'    => base_url("sign/{$docType}/{$role}/{$token}"),
        ]);
    }

    public function submit(string $docType, string $role, string $token)
    {
        $ctx = $this->resolveDocument($docType, $role, $token);
        if (! $ctx) {
            return view('signature/not_found');
        }

        $doc     = $ctx['doc'];
        $model   = $ctx['model'];
        $dataUrl = (string) $this->request->getPost('signature_data');
        $name    = trim((string) $this->request->getPost('signer_name'));
        $title   = trim((string) $this->request->getPost('signer_title'));

        if ($name === '') {
            return redirect()->back()->with('error', 'Nama penandatangan wajib diisi.');
        }

        $prefix = ($docType === 'quotation' ? 'quo_' : 'inv_') . $role . '_' . $doc['id'];
        $saved  = $this->docService->saveSignatureDataUrl($dataUrl, $prefix, $doc[$role . '_sign_image'] ?? null);
        if (! $saved) {
            return redirect()->back()->with('error', 'Tanda tangan tidak valid atau masih kosong. Silakan gambar tanda tangan di canvas.');
        }

        $model->update((int) $doc['id'], [
            $role . '_sign_name'  => mb_substr($name, 0, 120),
            $role . '_sign_title' => $title !== '' ? mb_substr($title, 0, 100) : null,
            $role . '_sign_image' => $saved,
            $role . '_signed_at'  => date('Y-m-d H:i:s'),
            $role . '_signed_ip'  => (string) $this->request->getIPAddress(),
        ]);

        return redirect()->to("sign/{$docType}/{$role}/{$token}")
            ->with('message', 'Terima kasih! Tanda tangan Anda berhasil disimpan.');
    }

    /**
     * @return array{doc:array<string,mixed>,items:list<array<string,mixed>>,otherCosts:list<array<string,mixed>>,model:QuotationModel|InvoiceModel}|null
     */
    private function resolveDocument(string $docType, string $role, string $token): ?array
    {
        $docType = strtolower($docType);
        $role    = strtolower($role);
        $token   = trim($token);

        if (! in_array($docType, ['quotation', 'invoice'], true) || ! in_array($role, ['owner', 'client'], true) || $token === '') {
            return null;
        }

        $tokenCol = $role . '_sign_token';

        if ($docType === 'quotation') {
            $model = new QuotationModel();
            $doc   = $model
                ->select('quotations.*, clients.name AS client_name, clients.pic_name AS client_pic, projects.name AS project_name')
                ->join('clients', 'clients.id = quotations.client_id', 'left')
                ->join('projects', 'projects.id = quotations.project_id', 'left')
                ->where("quotations.{$tokenCol}", $token)
                ->first();
            if (! $doc) {
                return null;
            }
            $items      = (new QuotationItemModel())->getByQuotation((int) $doc['id']);
            $otherCosts = (new QuotationOtherCostModel())->getByQuotation((int) $doc['id']);
            return ['doc' => $doc, 'items' => $items, 'otherCosts' => $otherCosts, 'model' => $model];
        }

        $model = new InvoiceModel();
        $doc   = $model
            ->select('invoices.*, clients.name AS client_name, clients.pic_name AS client_pic, projects.name AS project_name')
            ->join('clients', 'clients.id = invoices.client_id', 'left')
            ->join('projects', 'projects.id = invoices.project_id', 'left')
            ->where("invoices.{$tokenCol}", $token)
            ->first();
        if (! $doc) {
            return null;
        }
        $items      = (new InvoiceItemModel())->getByInvoice((int) $doc['id']);
        $otherCosts = (new InvoiceOtherCostModel())->getByInvoice((int) $doc['id']);
        return ['doc' => $doc, 'items' => $items, 'otherCosts' => $otherCosts, 'model' => $model];
    }
}
