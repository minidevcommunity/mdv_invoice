<?php

namespace App\Traits;

trait AuditableTrait
{
    /**
     * Otomatis inisialisasi allowedFields dan event callbacks untuk created_by dan updated_by
     */
    protected function initialize()
    {
        parent::initialize();

        if (property_exists($this, 'allowedFields') && is_array($this->allowedFields)) {
            if (! in_array('created_by', $this->allowedFields, true)) {
                $this->allowedFields[] = 'created_by';
            }
            if (! in_array('updated_by', $this->allowedFields, true)) {
                $this->allowedFields[] = 'updated_by';
            }
        }

        if (property_exists($this, 'beforeInsert') && is_array($this->beforeInsert)) {
            if (! in_array('setAuditCreated', $this->beforeInsert, true)) {
                $this->beforeInsert[] = 'setAuditCreated';
            }
        }

        if (property_exists($this, 'beforeUpdate') && is_array($this->beforeUpdate)) {
            if (! in_array('setAuditUpdated', $this->beforeUpdate, true)) {
                $this->beforeUpdate[] = 'setAuditUpdated';
            }
        }
    }

    /**
     * Callback sebelum insert: catat created_by dan updated_by dari user yang login
     */
    protected function setAuditCreated(array $data)
    {
        $userId = session()->get('user_id');
        if ($userId) {
            if (! isset($data['data']['created_by']) || empty($data['data']['created_by'])) {
                $data['data']['created_by'] = (int) $userId;
            }
            if (! isset($data['data']['updated_by']) || empty($data['data']['updated_by'])) {
                $data['data']['updated_by'] = (int) $userId;
            }
        }
        return $data;
    }

    /**
     * Callback sebelum update: catat updated_by dari user yang login
     */
    protected function setAuditUpdated(array $data)
    {
        $userId = session()->get('user_id');
        if ($userId) {
            $data['data']['updated_by'] = (int) $userId;
        }
        return $data;
    }
}
