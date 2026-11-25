<?php

namespace App\Services;

use App\Contact;

class ContactService
{
    /**
     * Store a "contact us" message (only fillable fields are persisted).
     */
    public function store(array $data): Contact
    {
        return Contact::create($data);
    }
}
