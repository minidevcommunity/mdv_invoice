<?php

namespace App\Controllers;

use App\Models\OtherCostCatalogModel;

class OtherCostCatalog extends BaseController
{
    protected OtherCostCatalogModel $catalogModel;

    public function __construct()
    {
        $this->catalogModel = new OtherCostCatalogModel();
    }

    public function index()
    {
        $search = trim((string) ($this->request->getGet('q') ?? ''));
        $tax    = trim((string) ($this->request->getGet('tax') ?? ''));
        $status = trim((string) ($this->request->getGet('status') ?? ''));

        $builder = $this->catalogModel;
        if ($search !== '') {
            $builder = $builder->groupStart()
                ->like('name', $search)
                ->orLike('description', $search)
            ->groupEnd();
        }
        if ($tax === '1' || $tax === '0') {
            $builder = $builder->where('default_tax_enabled', (int) $tax);
        }
        if ($status !== '') {
            $builder = $builder->where('status', $status);
        }

        $items = $builder->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();

        return view('other_cost_catalog/index', [
            'items'          => $items,
            'search'         => $search,
            'selectedTax'    => $tax,
            'selectedStatus' => $status,
        ]);
    }

    public function json()
    {
        $items = $this->catalogModel
            ->where('status', 'active')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        return $this->response->setJSON(['items' => $items]);
    }

    public function store()
    {
        $rules = [
            'name'        => 'required|min_length[2]|max_length[160]',
            'description' => 'permit_empty|max_length[2000]',
            'status'      => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actorId = (int) (session()->get('user_id') ?: 0);
        $amount  = max(0.0, (float) unformat_ribuan($this->request->getPost('default_amount') ?? 0));
        $taxOn   = $this->request->getPost('default_tax_enabled') === '1' ? 1 : 0;
        $taxPct  = max(0.0, min(100.0, (float) str_replace(',', '.', (string) ($this->request->getPost('default_tax_percent') ?? 11))));

        $this->catalogModel->insert([
            'name'                => trim((string) $this->request->getPost('name')),
            'description'         => trim((string) $this->request->getPost('description')) ?: null,
            'default_amount'      => $amount,
            'default_tax_enabled' => $taxOn,
            'default_tax_percent' => $taxPct,
            'status'              => (string) $this->request->getPost('status'),
            'sort_order'          => (int) ($this->request->getPost('sort_order') ?? 0),
            'created_by'          => $actorId ?: null,
            'updated_by'          => $actorId ?: null,
        ]);

        return redirect()->to('/other-cost-catalog')->with('message', 'Biaya lainnya berhasil ditambahkan ke katalog.');
    }

    public function update(int $id)
    {
        $item = $this->catalogModel->find($id);
        if (! $item) {
            return redirect()->to('/other-cost-catalog')->with('error', 'Data katalog biaya lainnya tidak ditemukan.');
        }

        $rules = [
            'name'        => 'required|min_length[2]|max_length[160]',
            'description' => 'permit_empty|max_length[2000]',
            'status'      => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actorId = (int) (session()->get('user_id') ?: 0);
        $amount  = max(0.0, (float) unformat_ribuan($this->request->getPost('default_amount') ?? 0));
        $taxOn   = $this->request->getPost('default_tax_enabled') === '1' ? 1 : 0;
        $taxPct  = max(0.0, min(100.0, (float) str_replace(',', '.', (string) ($this->request->getPost('default_tax_percent') ?? 11))));

        $this->catalogModel->update($id, [
            'name'                => trim((string) $this->request->getPost('name')),
            'description'         => trim((string) $this->request->getPost('description')) ?: null,
            'default_amount'      => $amount,
            'default_tax_enabled' => $taxOn,
            'default_tax_percent' => $taxPct,
            'status'              => (string) $this->request->getPost('status'),
            'sort_order'          => (int) ($this->request->getPost('sort_order') ?? 0),
            'updated_by'          => $actorId ?: null,
        ]);

        return redirect()->to('/other-cost-catalog')->with('message', 'Data katalog biaya lainnya berhasil diperbarui.');
    }

    public function toggleStatus(int $id)
    {
        $item = $this->catalogModel->find($id);
        if (! $item) {
            return redirect()->to('/other-cost-catalog')->with('error', 'Data tidak ditemukan.');
        }

        $this->catalogModel->update($id, [
            'status'     => $item['status'] === 'active' ? 'inactive' : 'active',
            'updated_by' => (int) (session()->get('user_id') ?: 0) ?: null,
        ]);

        return redirect()->to('/other-cost-catalog')->with('message', 'Status biaya lainnya berhasil diubah.');
    }

    public function delete(int $id)
    {
        $this->catalogModel->delete($id);
        return redirect()->to('/other-cost-catalog')->with('message', 'Biaya lainnya berhasil dihapus dari katalog.');
    }
}
