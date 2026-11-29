<?php
namespace App\Services;

use App\Models\CustomerModel;

class CustomerService
{
    public function __construct(private CustomerModel $customerModel) {}

    public function getAllCustomers(): array
    {
        return $this->customerModel->findAllWithStats();
    }
}
