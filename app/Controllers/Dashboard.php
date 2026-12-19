<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\InvoiceModel;
use App\Models\ProjectModel;
use App\Models\QuotationModel;
use App\Models\RoleModel;
use App\Models\UserModel;

class Dashboard extends BaseController
{
    protected UserModel $userModel;
    protected RoleModel $roleModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->roleModel = new RoleModel();
    }

    /**
     * Halaman utama Dashboard MDV Invoice.
     */
    public function index()
    {
        helper(['access', 'store']);

        $totalUsers      = 0;
        $activeUsers     = 0;
        $inactiveUsers   = 0;
        $recentUsers     = [];
        $rolesList       = [];
        $totalClients    = 0;
        $totalProjects   = 0;
        $quoteDealCount  = 0;
        $quoteDealTotal  = 0.0;
        $quoteSentCount  = 0;
        $invTotalAmount  = 0.0;
        $invPaidAmount   = 0.0;
        $invUnpaidCount  = 0;
        $recentQuotes    = [];
        $recentInvoices  = [];

        try {
            $totalUsers    = $this->userModel->countAllResults(false);
            $activeUsers   = (clone $this->userModel)->where('status', 'active')->countAllResults();
            $inactiveUsers = (clone $this->userModel)->where('status', 'inactive')->countAllResults();
            $recentUsers   = $this->userModel->orderBy('id', 'DESC')->findAll(5);
            $rolesList     = array_values($this->roleModel->getAllBySlug(true));

            $clientModel   = new ClientModel();
            $projectModel  = new ProjectModel();
            $quoteModel    = new QuotationModel();
            $invoiceModel  = new InvoiceModel();

            $totalClients  = $clientModel->countAllResults();
            $totalProjects = $projectModel->countAllResults();

            $dealRow        = $quoteModel->select('COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS total')->where('status', 'deal')->first();
            $quoteDealCount = (int) ($dealRow['cnt'] ?? 0);
            $quoteDealTotal = (float) ($dealRow['total'] ?? 0);
            $quoteSentCount = $quoteModel->where('status', 'sent')->countAllResults();

            $invRow         = $invoiceModel->select('COALESCE(SUM(total_amount),0) AS total, COALESCE(SUM(paid_amount),0) AS paid')->where('status !=', 'cancelled')->first();
            $invTotalAmount = (float) ($invRow['total'] ?? 0);
            $invPaidAmount  = (float) ($invRow['paid'] ?? 0);
            $invUnpaidCount = $invoiceModel->where('status !=', 'cancelled')->whereIn('payment_status', ['unpaid', 'partial', 'overdue'])->countAllResults();

            $recentQuotes = $quoteModel
                ->select('quotations.id, quotations.quote_number, quotations.total_amount, quotations.status, clients.name AS client_name')
                ->join('clients', 'clients.id = quotations.client_id', 'left')
                ->orderBy('quotations.id', 'DESC')
                ->findAll(5);

            $recentInvoices = $invoiceModel
                ->select('invoices.id, invoices.invoice_number, invoices.total_amount, invoices.paid_amount, invoices.status, invoices.payment_status, clients.name AS client_name')
                ->join('clients', 'clients.id = invoices.client_id', 'left')
                ->orderBy('invoices.id', 'DESC')
                ->findAll(5);
        } catch (\Throwable $e) {
            // Abaikan jika tabel belum dimigrasi
        }

        $storeSettings = get_store_settings();
        $subStatus     = get_subscription_status($storeSettings);

        return view('dashboard', [
            'totalUsers'     => $totalUsers,
            'activeUsers'    => $activeUsers,
            'inactiveUsers'  => $inactiveUsers,
            'totalRoles'     => count($rolesList),
            'recentUsers'    => $recentUsers,
            'rolesList'      => $rolesList,
            'totalClients'   => $totalClients,
            'totalProjects'  => $totalProjects,
            'quoteDealCount' => $quoteDealCount,
            'quoteDealTotal' => $quoteDealTotal,
            'quoteSentCount' => $quoteSentCount,
            'invTotalAmount' => $invTotalAmount,
            'invPaidAmount'  => $invPaidAmount,
            'invBalance'     => max(0.0, $invTotalAmount - $invPaidAmount),
            'invUnpaidCount' => $invUnpaidCount,
            'recentQuotes'   => $recentQuotes,
            'recentInvoices' => $recentInvoices,
            'storeSettings'  => $storeSettings,
            'subStatus'      => $subStatus,
        ]);
    }
}
