<?php

namespace App\Services\Credibled;

// add/update by tanmay das 11-12-26: 409 from POST checks/ -- Credibled already has this check; it names the existing uuid
class CredibledDuplicateException extends CredibledException
{
    public function existingUuid(): ?string
    {
        $uuid = $this->body['existing_check_uuid'] ?? ($this->body['data']['existing_check_uuid'] ?? null);

        return is_string($uuid) && $uuid !== '' ? $uuid : null;
    }
}
