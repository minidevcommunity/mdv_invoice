<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\InvoiceItemModel;
use App\Models\InvoiceModel;
use App\Models\ProjectModel;
use App\Models\QuotationItemModel;
use App\Models\QuotationModel;
use App\Services\DocumentService;

class Project extends BaseController
{
    protected ProjectModel $projectModel;
    protected ClientModel $clientModel;
    protected QuotationModel $quotationModel;
    protected InvoiceModel $invoiceModel;

    public function __construct()
    {
        $this->projectModel   = new ProjectModel();
        $this->clientModel    = new ClientModel();
        $this->quotationModel = new QuotationModel();
        $this->invoiceModel   = new InvoiceModel();
    }

    public function index()
    {
        $search   = trim((string) ($this->request->getGet('q') ?? ''));
        $clientId = (int) ($this->request->getGet('client_id') ?? 0);
        $status   = trim((string) ($this->request->getGet('status') ?? ''));

        $builder = $this->projectModel
            ->select('projects.*, clients.name AS client_name, clients.code AS client_code')
            ->join('clients', 'clients.id = projects.client_id', 'left');

        if ($search !== '') {
            $builder = $builder->groupStart()
                ->like('projects.name', $search)
                ->orLike('projects.code', $search)
                ->orLike('clients.name', $search)
            ->groupEnd();
        }
        if ($clientId > 0) {
            $builder = $builder->where('projects.client_id', $clientId);
        }
        if ($status !== '') {
            $builder = $builder->where('projects.status', $status);
        }

        $projects = $builder->orderBy('projects.id', 'DESC')->findAll();

        $quoteStats = [];
        foreach ($this->quotationModel->select('project_id, COUNT(*) AS cnt, MAX(CASE WHEN status = "deal" THEN total_amount ELSE 0 END) AS deal_amt')->groupBy('project_id')->findAll() as $r) {
            $quoteStats[(int) $r['project_id']] = [
                'count' => (int) $r['cnt'],
                'deal'  => (float) $r['deal_amt'],
            ];
        }

        $invStats = [];
        foreach ($this->invoiceModel->select('project_id, COUNT(*) AS cnt, SUM(CASE WHEN status != "cancelled" THEN total_amount ELSE 0 END) AS total, SUM(CASE WHEN status != "cancelled" THEN paid_amount ELSE 0 END) AS paid')->groupBy('project_id')->findAll() as $r) {
            $invStats[(int) $r['project_id']] = [
                'count' => (int) $r['cnt'],
                'total' => (float) $r['total'],
                'paid'  => (float) $r['paid'],
            ];
        }

        foreach ($projects as &$p) {
            $pid              = (int) $p['id'];
            $p['quote_count'] = $quoteStats[$pid]['count'] ?? 0;
            $p['deal_amount'] = $quoteStats[$pid]['deal'] ?? 0.0;
            $p['inv_count']   = $invStats[$pid]['count'] ?? 0;
            $p['inv_total']   = $invStats[$pid]['total'] ?? 0.0;
            $p['inv_paid']    = $invStats[$pid]['paid'] ?? 0.0;
            $p['inv_balance'] = max(0.0, $p['inv_total'] - $p['inv_paid']);
        }
        unset($p);

        $clients = $this->clientModel->orderBy('name', 'ASC')->findAll();

        return view('project/index', [
            'projects'       => $projects,
            'clients'        => $clients,
            'search'         => $search,
            'selectedClient' => $clientId,
            'selectedStatus' => $status,
            'statuses'       => DocumentService::projectStatuses(),
            'nextCode'       => $this->projectModel->generateCode(),
        ]);
    }

    public function detail(int $id)
    {
        $project = $this->projectModel
            ->select('projects.*, clients.name AS client_name, clients.code AS client_code, clients.pic_name AS client_pic, clients.phone AS client_phone, clients.email AS client_email, clients.address AS client_address')
            ->join('clients', 'clients.id = projects.client_id', 'left')
            ->where('projects.id', $id)
            ->first();

        if (! $project) {
            return redirect()->to('/project')->with('error', 'Project tidak ditemukan.');
        }

        $quotations = $this->quotationModel
            ->where('project_id', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        $invoices = $this->invoiceModel
            ->where('project_id', $id)
            ->orderBy('id', 'DESC')
            ->findAll();

        $totalInvoiced = 0.0;
        $totalPaid     = 0.0;
        foreach ($invoices as $inv) {
            if (($inv['status'] ?? '') !== 'cancelled') {
                $totalInvoiced += (float) ($inv['total_amount'] ?? 0);
                $totalPaid     += (float) ($inv['paid_amount'] ?? 0);
            }
        }

        $dealTotal = 0.0;
        foreach ($quotations as $q) {
            if (($q['status'] ?? '') === 'deal') {
                $dealTotal = max($dealTotal, (float) ($q['total_amount'] ?? 0));
            }
        }

        $clients = $this->clientModel->orderBy('name', 'ASC')->findAll();

        return view('project/detail', [
            'project'       => $project,
            'clients'       => $clients,
            'quotations'    => $quotations,
            'invoices'      => $invoices,
            'dealTotal'     => $dealTotal,
            'totalInvoiced' => $totalInvoiced,
            'totalPaid'     => $totalPaid,
            'totalBalance'  => max(0.0, $totalInvoiced - $totalPaid),
            'statuses'      => DocumentService::projectStatuses(),
        ]);
    }

    public function store()
    {
        $rules = [
            'client_id'   => 'required|integer',
            'code'        => 'permit_empty|max_length[40]',
            'name'        => 'required|min_length[2]|max_length[180]',
            'description' => 'permit_empty|max_length[2000]',
            'notes'       => 'permit_empty|max_length[2000]',
            'status'      => 'required|in_list[prospect,in_progress,completed,on_hold,cancelled]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $clientId = (int) $this->request->getPost('client_id');
        if (! $this->clientModel->find($clientId)) {
            return redirect()->back()->withInput()->with('error', 'Client tidak ditemukan.');
        }

        $actorId = (int) (session()->get('user_id') ?: 0);
        $code    = trim((string) $this->request->getPost('code')) ?: $this->projectModel->generateCode();

        $pid = $this->projectModel->insert([
            'client_id'   => $clientId,
            'code'        => $code,
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'notes'       => trim((string) $this->request->getPost('notes')) ?: null,
            'status'      => (string) $this->request->getPost('status'),
            'created_by'  => $actorId ?: null,
            'updated_by'  => $actorId ?: null,
        ], true);

        return redirect()->to('/project/detail/' . $pid)->with('message', 'Project baru berhasil dibuat.');
    }

    public function update(int $id)
    {
        $project = $this->projectModel->find($id);
        if (! $project) {
            return redirect()->to('/project')->with('error', 'Project tidak ditemukan.');
        }

        $rules = [
            'client_id'   => 'required|integer',
            'code'        => 'permit_empty|max_length[40]',
            'name'        => 'required|min_length[2]|max_length[180]',
            'description' => 'permit_empty|max_length[2000]',
            'notes'       => 'permit_empty|max_length[2000]',
            'status'      => 'required|in_list[prospect,in_progress,completed,on_hold,cancelled]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actorId = (int) (session()->get('user_id') ?: 0);
        $this->projectModel->update($id, [
            'client_id'   => (int) $this->request->getPost('client_id'),
            'code'        => trim((string) $this->request->getPost('code')) ?: $project['code'],
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'notes'       => trim((string) $this->request->getPost('notes')) ?: null,
            'status'      => (string) $this->request->getPost('status'),
            'updated_by'  => $actorId ?: null,
        ]);

        $redirectTo = $this->request->getPost('redirect_to') === 'detail' ? ('/project/detail/' . $id) : '/project';
        return redirect()->to($redirectTo)->with('message', 'Project berhasil diperbarui.');
    }

    public function updateStatus(int $id)
    {
        $project = $this->projectModel->find($id);
        if (! $project) {
            return redirect()->to('/project')->with('error', 'Project tidak ditemukan.');
        }

        $status = (string) $this->request->getPost('status');
        if (! array_key_exists($status, DocumentService::projectStatuses())) {
            return redirect()->back()->with('error', 'Status project tidak valid.');
        }

        $this->projectModel->update($id, [
            'status'     => $status,
            'updated_by' => (int) (session()->get('user_id') ?: 0) ?: null,
        ]);

        return redirect()->back()->with('message', 'Status project berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $project = $this->projectModel->find($id);
        if (! $project) {
            return redirect()->to('/project')->with('error', 'Project tidak ditemukan.');
        }

        $qCount = $this->quotationModel->where('project_id', $id)->countAllResults();
        $iCount = $this->invoiceModel->where('project_id', $id)->countAllResults();
        if ($qCount > 0 || $iCount > 0) {
            return redirect()->back()->with('error', 'Project tidak dapat dihapus karena masih memiliki Penawaran atau Invoice terkait.');
        }

        $this->projectModel->delete($id);
        return redirect()->to('/project')->with('message', 'Project berhasil dihapus.');
    }
}
