<?php

namespace App\Controllers;

use App\Models\ClientModel;
use App\Models\InvoiceModel;
use App\Models\ProjectModel;
use App\Models\QuotationModel;

class Client extends BaseController
{
    protected ClientModel $clientModel;
    protected ProjectModel $projectModel;
    protected QuotationModel $quotationModel;
    protected InvoiceModel $invoiceModel;

    public function __construct()
    {
        $this->clientModel    = new ClientModel();
        $this->projectModel   = new ProjectModel();
        $this->quotationModel = new QuotationModel();
        $this->invoiceModel   = new InvoiceModel();
    }

    public function index()
    {
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $status = trim((string) ($this->request->getGet('status') ?? ''));

        $builder = $this->clientModel;
        if ($search !== '') {
            $builder = $builder->groupStart()
                ->like('code', $search)
                ->orLike('name', $search)
                ->orLike('pic_name', $search)
                ->orLike('phone', $search)
                ->orLike('email', $search)
            ->groupEnd();
        }
        if ($status !== '') {
            $builder = $builder->where('status', $status);
        }

        $clients = $builder->orderBy('id', 'DESC')->findAll();

        // Hitung agregat project, penawaran deal, total invoice, & terbayar per client
        $projectCounts = [];
        foreach ($this->projectModel->select('client_id, COUNT(*) AS cnt')->groupBy('client_id')->findAll() as $r) {
            $projectCounts[(int) $r['client_id']] = (int) $r['cnt'];
        }

        $dealTotals = [];
        foreach ($this->quotationModel->select('client_id, SUM(total_amount) AS total')->where('status', 'deal')->groupBy('client_id')->findAll() as $r) {
            $dealTotals[(int) $r['client_id']] = (float) $r['total'];
        }

        $invTotals = [];
        $invPaid   = [];
        foreach ($this->invoiceModel->select('client_id, SUM(total_amount) AS total, SUM(paid_amount) AS paid')->where('status !=', 'cancelled')->groupBy('client_id')->findAll() as $r) {
            $cid             = (int) $r['client_id'];
            $invTotals[$cid] = (float) $r['total'];
            $invPaid[$cid]   = (float) $r['paid'];
        }

        foreach ($clients as &$c) {
            $cid                  = (int) $c['id'];
            $c['project_count']   = $projectCounts[$cid] ?? 0;
            $c['deal_total']      = $dealTotals[$cid] ?? 0.0;
            $c['invoice_total']   = $invTotals[$cid] ?? 0.0;
            $c['invoice_paid']    = $invPaid[$cid] ?? 0.0;
            $c['invoice_balance'] = max(0.0, $c['invoice_total'] - $c['invoice_paid']);
        }
        unset($c);

        $totalClients  = $this->clientModel->countAllResults(false);
        $activeClients = (clone $this->clientModel)->where('status', 'active')->countAllResults();

        return view('client/index', [
            'clients'        => $clients,
            'search'         => $search,
            'selectedStatus' => $status,
            'totalClients'   => $totalClients,
            'activeClients'  => $activeClients,
            'nextCode'       => $this->clientModel->generateCode(),
        ]);
    }

    public function store()
    {
        $rules = [
            'code'     => 'permit_empty|max_length[30]',
            'name'     => 'required|min_length[2]|max_length[150]',
            'pic_name' => 'permit_empty|max_length[120]',
            'phone'    => 'permit_empty|max_length[40]',
            'email'    => 'permit_empty|valid_email|max_length[150]',
            'address'  => 'permit_empty|max_length[1000]',
            'notes'    => 'permit_empty|max_length[1000]',
            'status'   => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actorId = (int) (session()->get('user_id') ?: 0);
        $code    = trim((string) $this->request->getPost('code')) ?: $this->clientModel->generateCode();

        $this->clientModel->insert([
            'code'       => $code,
            'name'       => trim((string) $this->request->getPost('name')),
            'pic_name'   => trim((string) $this->request->getPost('pic_name')) ?: null,
            'phone'      => trim((string) $this->request->getPost('phone')) ?: null,
            'email'      => trim((string) $this->request->getPost('email')) ?: null,
            'address'    => trim((string) $this->request->getPost('address')) ?: null,
            'notes'      => trim((string) $this->request->getPost('notes')) ?: null,
            'status'     => (string) $this->request->getPost('status'),
            'created_by' => $actorId ?: null,
            'updated_by' => $actorId ?: null,
        ]);

        return redirect()->to('/client')->with('message', 'Data client berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $client = $this->clientModel->find($id);
        if (! $client) {
            return redirect()->to('/client')->with('error', 'Data client tidak ditemukan.');
        }

        $rules = [
            'code'     => 'permit_empty|max_length[30]',
            'name'     => 'required|min_length[2]|max_length[150]',
            'pic_name' => 'permit_empty|max_length[120]',
            'phone'    => 'permit_empty|max_length[40]',
            'email'    => 'permit_empty|valid_email|max_length[150]',
            'address'  => 'permit_empty|max_length[1000]',
            'notes'    => 'permit_empty|max_length[1000]',
            'status'   => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actorId = (int) (session()->get('user_id') ?: 0);

        $this->clientModel->update($id, [
            'code'       => trim((string) $this->request->getPost('code')) ?: $client['code'],
            'name'       => trim((string) $this->request->getPost('name')),
            'pic_name'   => trim((string) $this->request->getPost('pic_name')) ?: null,
            'phone'      => trim((string) $this->request->getPost('phone')) ?: null,
            'email'      => trim((string) $this->request->getPost('email')) ?: null,
            'address'    => trim((string) $this->request->getPost('address')) ?: null,
            'notes'      => trim((string) $this->request->getPost('notes')) ?: null,
            'status'     => (string) $this->request->getPost('status'),
            'updated_by' => $actorId ?: null,
        ]);

        return redirect()->to('/client')->with('message', 'Data client berhasil diperbarui.');
    }

    public function toggleStatus(int $id)
    {
        $client = $this->clientModel->find($id);
        if (! $client) {
            return redirect()->to('/client')->with('error', 'Data client tidak ditemukan.');
        }

        $newStatus = $client['status'] === 'active' ? 'inactive' : 'active';
        $actorId   = (int) (session()->get('user_id') ?: 0);

        $this->clientModel->update($id, [
            'status'     => $newStatus,
            'updated_by' => $actorId ?: null,
        ]);

        return redirect()->to('/client')->with('message', 'Status client berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        $client = $this->clientModel->find($id);
        if (! $client) {
            return redirect()->to('/client')->with('error', 'Data client tidak ditemukan.');
        }

        $hasProjects = $this->projectModel->where('client_id', $id)->countAllResults() > 0;
        if ($hasProjects) {
            return redirect()->to('/client')->with('error', 'Client tidak dapat dihapus karena masih memiliki Project terkait. Hapus/pindahkan project terlebih dahulu atau nonaktifkan client.');
        }

        $this->clientModel->delete($id);
        return redirect()->to('/client')->with('message', 'Data client berhasil dihapus.');
    }
}
