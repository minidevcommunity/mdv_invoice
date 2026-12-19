<?php

namespace App\Controllers;

use App\Models\StoreBankAccountModel;
use App\Models\StoreSettingModel;
use App\Models\StoreSubscriptionItemModel;

class StoreSetting extends BaseController
{
    protected StoreSettingModel $storeSettingModel;
    protected StoreSubscriptionItemModel $subItemModel;
    protected StoreBankAccountModel $bankModel;

    public function __construct()
    {
        $this->storeSettingModel = new StoreSettingModel();
        $this->subItemModel      = new StoreSubscriptionItemModel();
        $this->bankModel         = new StoreBankAccountModel();
    }

    public function index()
    {
        $settings  = get_store_settings();
        $subStatus = get_subscription_status($settings);
        $tab       = strtolower(trim((string) ($this->request->getGet('tab') ?? 'store')));
        $activeTab = in_array($tab, ['store', 'bank', 'subscribe'], true) ? $tab : 'store';
        $banks     = $this->bankModel->orderBy('is_default', 'DESC')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();

        return view('store_setting/index', [
            'settings'     => $settings,
            'subStatus'    => $subStatus,
            'banks'        => $banks,
            'activeTab'    => $activeTab,
            'canEditStore' => can_do('store_setting', 'edit'),
            'canManageSub' => is_superadmin(),
        ]);
    }

    public function update()
    {
        if (! can_do('store_setting', 'edit')) {
            return redirect()->to('/store-setting')->with('error', 'Anda tidak memiliki izin untuk mengubah profil toko.');
        }

        $rules = [
            'store_name'    => 'required|min_length[2]|max_length[120]',
            'store_tagline' => 'permit_empty|max_length[120]',
            'store_phone'   => 'permit_empty|max_length[30]',
            'store_email'   => 'permit_empty|valid_email|max_length[120]',
            'store_address' => 'permit_empty|max_length[500]',
        ];

        $logoFile = $this->request->getFile('store_logo');
        if ($logoFile && $logoFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['store_logo'] = 'uploaded[store_logo]|is_image[store_logo]|max_size[store_logo,2048]|mime_in[store_logo,image/png,image/jpeg,image/jpg,image/webp]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $current = $this->storeSettingModel->orderBy('id', 'ASC')->first();
        $now     = date('Y-m-d H:i:s');
        $actorId = (int) (session()->get('user_id') ?: 0);

        $logoRelPath = (string) ($current['store_logo'] ?? '');
        $removeLogo  = $this->request->getPost('remove_logo') === '1';

        if ($removeLogo && $logoRelPath !== '') {
            $this->deleteLogoFile($logoRelPath);
            $logoRelPath = '';
        }

        if ($logoFile && $logoFile->getError() !== UPLOAD_ERR_NO_FILE && $logoFile->isValid() && ! $logoFile->hasMoved()) {
            $uploadDir = FCPATH . 'uploads/store';
            if (! is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            if ($logoRelPath !== '') {
                $this->deleteLogoFile($logoRelPath);
            }

            $newName = $logoFile->getRandomName();
            $logoFile->move($uploadDir, $newName);
            $logoRelPath = 'uploads/store/' . $newName;
        }

        $payload = [
            'store_name'    => trim((string) $this->request->getPost('store_name')),
            'store_tagline' => trim((string) $this->request->getPost('store_tagline')),
            'store_phone'   => trim((string) $this->request->getPost('store_phone')),
            'store_email'   => trim((string) $this->request->getPost('store_email')),
            'store_address' => trim((string) $this->request->getPost('store_address')),
            'store_logo'    => $logoRelPath !== '' ? $logoRelPath : null,
            'updated_by'    => $actorId ?: null,
            'updated_at'    => $now,
        ];

        if ($current && ! empty($current['id'])) {
            $this->storeSettingModel->update((int) $current['id'], $payload);
        } else {
            $payload['created_at'] = $now;
            $this->storeSettingModel->insert($payload);
        }

        StoreSettingModel::clearCache();

        return redirect()->to('/store-setting?tab=store')->with('message', 'Profil toko berhasil disimpan.');
    }

    public function updateSubscription()
    {
        if (! is_superadmin()) {
            return redirect()->to('/store-setting?tab=subscribe')->with('error', 'Pengaturan subscribe hanya dapat diubah oleh Superadmin.');
        }

        $rules = [
            'first_used_at'        => 'required|valid_date[Y-m-d]',
            'subscribe_years'      => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[20]',
            'subscribe_expires_at' => 'required|valid_date[Y-m-d]',
        ];

        $rawNames   = $this->request->getPost('item_names');
        $rawAmounts = $this->request->getPost('item_amounts');
        $items      = [];

        if (is_array($rawNames)) {
            $rawAmountsArr = is_array($rawAmounts) ? $rawAmounts : [];
            foreach ($rawNames as $idx => $nm) {
                $cleanName = trim((string) $nm);
                if ($cleanName === '') {
                    continue;
                }
                $amtRaw = (string) ($rawAmountsArr[$idx] ?? '0');
                $amt    = max(0.0, (float) preg_replace('/[^0-9]/', '', $amtRaw));
                $items[] = [
                    'item_name' => $cleanName,
                    'amount'    => $amt,
                ];
            }

            if (empty($items)) {
                return redirect()->back()->withInput()->with('error', 'Minimal 1 rincian biaya subscribe harus diisi.');
            }
        } else {
            $rules['subscribe_price'] = 'required|numeric|greater_than_equal_to[0]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if (! empty($items)) {
            $totalPrice = $this->subItemModel->replaceItems($items);
        } else {
            $totalPrice = max(0.0, (float) $this->request->getPost('subscribe_price'));
            $this->subItemModel->replaceItems([
                ['item_name' => 'Biaya Subscribe', 'amount' => $totalPrice],
            ]);
        }

        $current = $this->storeSettingModel->orderBy('id', 'ASC')->first();
        $now     = date('Y-m-d H:i:s');
        $actorId = (int) (session()->get('user_id') ?: 0);

        $firstUsed = trim((string) $this->request->getPost('first_used_at'));
        $years     = max(1, (int) $this->request->getPost('subscribe_years'));
        $expiresAt = trim((string) $this->request->getPost('subscribe_expires_at'));

        $payload = [
            'subscribe_price'      => $totalPrice,
            'first_used_at'        => $firstUsed,
            'subscribe_years'      => $years,
            'subscribe_expires_at' => $expiresAt,
            'updated_by'           => $actorId ?: null,
            'updated_at'           => $now,
        ];

        if ($current && ! empty($current['id'])) {
            $this->storeSettingModel->update((int) $current['id'], $payload);
        } else {
            $payload['store_name'] = 'MDV Invoice';
            $payload['created_at'] = $now;
            $this->storeSettingModel->insert($payload);
        }

        StoreSettingModel::clearCache();

        return redirect()->to('/store-setting?tab=subscribe')->with('message', 'Pengaturan subscribe & rincian biaya berhasil diperbarui.');
    }

    public function updateTc()
    {
        if (! can_do('store_setting', 'edit')) {
            return redirect()->to('/store-setting?tab=bank')->with('error', 'Anda tidak memiliki izin mengubah template T&C.');
        }

        $current = $this->storeSettingModel->orderBy('id', 'ASC')->first();
        $now     = date('Y-m-d H:i:s');
        $actorId = (int) (session()->get('user_id') ?: 0);

        $payload = [
            'default_quotation_tc' => trim((string) $this->request->getPost('default_quotation_tc')),
            'default_invoice_tc'   => trim((string) $this->request->getPost('default_invoice_tc')),
            'updated_by'           => $actorId ?: null,
            'updated_at'           => $now,
        ];

        if ($current && ! empty($current['id'])) {
            $this->storeSettingModel->update((int) $current['id'], $payload);
        } else {
            $payload['store_name'] = 'MDV Invoice';
            $payload['created_at'] = $now;
            $this->storeSettingModel->insert($payload);
        }

        StoreSettingModel::clearCache();
        return redirect()->to('/store-setting?tab=bank')->with('message', 'Template Syarat & Ketentuan (T&C) berhasil disimpan.');
    }

    public function storeBank()
    {
        if (! can_do('store_setting', 'edit')) {
            return redirect()->to('/store-setting?tab=bank')->with('error', 'Anda tidak memiliki izin menambah rekening bank.');
        }

        $rules = [
            'bank_name'      => 'required|max_length[80]',
            'account_number' => 'required|max_length[60]',
            'account_holder' => 'required|max_length[120]',
            'branch'         => 'permit_empty|max_length[120]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/store-setting?tab=bank')->withInput()->with('errors', $this->validator->getErrors());
        }

        $isDefault = $this->request->getPost('is_default') === '1' ? 1 : 0;
        if ($isDefault) {
            $this->bankModel->where('is_default', 1)->set(['is_default' => 0])->update();
        }

        $this->bankModel->insert([
            'bank_name'      => trim((string) $this->request->getPost('bank_name')),
            'account_number' => trim((string) $this->request->getPost('account_number')),
            'account_holder' => trim((string) $this->request->getPost('account_holder')),
            'branch'         => trim((string) $this->request->getPost('branch')) ?: null,
            'is_default'     => $isDefault,
            'status'         => $this->request->getPost('status') === 'inactive' ? 'inactive' : 'active',
            'sort_order'     => (int) ($this->request->getPost('sort_order') ?? 0),
        ]);

        return redirect()->to('/store-setting?tab=bank')->with('message', 'Rekening bank berhasil ditambahkan.');
    }

    public function updateBank(int $id)
    {
        if (! can_do('store_setting', 'edit')) {
            return redirect()->to('/store-setting?tab=bank')->with('error', 'Anda tidak memiliki izin mengubah rekening bank.');
        }

        $bank = $this->bankModel->find($id);
        if (! $bank) {
            return redirect()->to('/store-setting?tab=bank')->with('error', 'Data rekening tidak ditemukan.');
        }

        $rules = [
            'bank_name'      => 'required|max_length[80]',
            'account_number' => 'required|max_length[60]',
            'account_holder' => 'required|max_length[120]',
            'branch'         => 'permit_empty|max_length[120]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/store-setting?tab=bank')->withInput()->with('errors', $this->validator->getErrors());
        }

        $isDefault = $this->request->getPost('is_default') === '1' ? 1 : 0;
        if ($isDefault) {
            $this->bankModel->where('id !=', $id)->set(['is_default' => 0])->update();
        }

        $this->bankModel->update($id, [
            'bank_name'      => trim((string) $this->request->getPost('bank_name')),
            'account_number' => trim((string) $this->request->getPost('account_number')),
            'account_holder' => trim((string) $this->request->getPost('account_holder')),
            'branch'         => trim((string) $this->request->getPost('branch')) ?: null,
            'is_default'     => $isDefault,
            'status'         => $this->request->getPost('status') === 'inactive' ? 'inactive' : 'active',
            'sort_order'     => (int) ($this->request->getPost('sort_order') ?? 0),
        ]);

        return redirect()->to('/store-setting?tab=bank')->with('message', 'Rekening bank berhasil diperbarui.');
    }

    public function deleteBank(int $id)
    {
        if (! can_do('store_setting', 'edit')) {
            return redirect()->to('/store-setting?tab=bank')->with('error', 'Anda tidak memiliki izin menghapus rekening bank.');
        }

        $this->bankModel->delete($id);
        return redirect()->to('/store-setting?tab=bank')->with('message', 'Rekening bank berhasil dihapus.');
    }

    private function deleteLogoFile(string $relPath): void
    {
        $clean = ltrim(str_replace('\\', '/', $relPath), '/');
        if (! str_starts_with($clean, 'uploads/store/')) {
            return;
        }
        $fullPath = FCPATH . $clean;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
