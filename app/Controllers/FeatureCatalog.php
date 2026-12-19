<?php

namespace App\Controllers;

use App\Models\FeatureCatalogModel;

class FeatureCatalog extends BaseController
{
    protected FeatureCatalogModel $catalogModel;

    public function __construct()
    {
        $this->catalogModel = new FeatureCatalogModel();
    }

    public function index()
    {
        $search   = trim((string) ($this->request->getGet('q') ?? ''));
        $category = trim((string) ($this->request->getGet('category') ?? ''));
        $status   = trim((string) ($this->request->getGet('status') ?? ''));

        $builder = $this->catalogModel;
        if ($search !== '') {
            $builder = $builder->groupStart()
                ->like('name', $search)
                ->orLike('description', $search)
                ->orLike('category', $search)
            ->groupEnd();
        }
        if ($category !== '') {
            $builder = $builder->where('category', $category);
        }
        if ($status !== '') {
            $builder = $builder->where('status', $status);
        }

        $items      = $builder->orderBy('category', 'ASC')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
        $categories = $this->catalogModel->getDistinctCategories();

        return view('feature_catalog/index', [
            'items'            => $items,
            'categories'       => $categories,
            'search'           => $search,
            'selectedCategory' => $category,
            'selectedStatus'   => $status,
        ]);
    }

    public function json()
    {
        $items = $this->catalogModel
            ->where('status', 'active')
            ->orderBy('category', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        return $this->response->setJSON(['items' => $items]);
    }

    public function store()
    {
        $rules = [
            'category'      => 'required|max_length[80]',
            'name'          => 'required|min_length[2]|max_length[160]',
            'description'   => 'permit_empty|max_length[2000]',
            'unit'          => 'required|max_length[40]',
            'status'        => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actorId = (int) (session()->get('user_id') ?: 0);
        $price   = max(0.0, (float) unformat_ribuan($this->request->getPost('default_price') ?? 0));

        $this->catalogModel->insert([
            'category'      => trim((string) $this->request->getPost('category')),
            'name'          => trim((string) $this->request->getPost('name')),
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
            'unit'          => trim((string) $this->request->getPost('unit')) ?: 'Modul',
            'default_price' => $price,
            'status'        => (string) $this->request->getPost('status'),
            'sort_order'    => (int) ($this->request->getPost('sort_order') ?? 0),
            'created_by'    => $actorId ?: null,
            'updated_by'    => $actorId ?: null,
        ]);

        return redirect()->to('/feature-catalog')->with('message', 'Fitur baru berhasil ditambahkan ke katalog.');
    }

    public function update(int $id)
    {
        $item = $this->catalogModel->find($id);
        if (! $item) {
            return redirect()->to('/feature-catalog')->with('error', 'Data katalog fitur tidak ditemukan.');
        }

        $rules = [
            'category'      => 'required|max_length[80]',
            'name'          => 'required|min_length[2]|max_length[160]',
            'description'   => 'permit_empty|max_length[2000]',
            'unit'          => 'required|max_length[40]',
            'status'        => 'required|in_list[active,inactive]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actorId = (int) (session()->get('user_id') ?: 0);
        $price   = max(0.0, (float) unformat_ribuan($this->request->getPost('default_price') ?? 0));

        $this->catalogModel->update($id, [
            'category'      => trim((string) $this->request->getPost('category')),
            'name'          => trim((string) $this->request->getPost('name')),
            'description'   => trim((string) $this->request->getPost('description')) ?: null,
            'unit'          => trim((string) $this->request->getPost('unit')) ?: 'Modul',
            'default_price' => $price,
            'status'        => (string) $this->request->getPost('status'),
            'sort_order'    => (int) ($this->request->getPost('sort_order') ?? 0),
            'updated_by'    => $actorId ?: null,
        ]);

        return redirect()->to('/feature-catalog')->with('message', 'Data katalog fitur berhasil diperbarui.');
    }

    public function toggleStatus(int $id)
    {
        $item = $this->catalogModel->find($id);
        if (! $item) {
            return redirect()->to('/feature-catalog')->with('error', 'Data tidak ditemukan.');
        }

        $this->catalogModel->update($id, [
            'status'     => $item['status'] === 'active' ? 'inactive' : 'active',
            'updated_by' => (int) (session()->get('user_id') ?: 0) ?: null,
        ]);

        return redirect()->to('/feature-catalog')->with('message', 'Status fitur berhasil diubah.');
    }

    public function delete(int $id)
    {
        $this->catalogModel->delete($id);
        return redirect()->to('/feature-catalog')->with('message', 'Fitur berhasil dihapus dari katalog.');
    }
}
