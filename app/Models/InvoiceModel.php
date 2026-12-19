<?php

namespace App\Models;

use CodeIgniter\Model;

class InvoiceModel extends Model
{
    protected $table            = 'invoices';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'client_id',
        'project_id',
        'quotation_id',
        'invoice_number',
        'title',
        'term_label',
        'term_percent',
        'invoice_date',
        'due_date',
        'status',
        'payment_status',
        'subtotal',
        'discount_type',
        'discount_value',
        'discount_amount',
        'tax_enabled',
        'tax_percent',
        'tax_amount',
        'other_cost_subtotal',
        'other_cost_tax_amount',
        'other_cost_total',
        'total_amount',
        'paid_amount',
        'annual_cost_note',
        'annual_cost_amount',
        'bank_account_id',
        'terms_conditions',
        'notes',
        'owner_sign_token',
        'owner_sign_name',
        'owner_sign_title',
        'owner_sign_image',
        'owner_signed_at',
        'owner_signed_ip',
        'client_sign_token',
        'client_sign_name',
        'client_sign_title',
        'client_sign_image',
        'client_signed_at',
        'client_signed_ip',
        'created_by',
        'updated_by',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
