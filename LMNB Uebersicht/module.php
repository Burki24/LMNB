<?php

declare(strict_types=1);

class LMNBUebersicht extends IPSModuleStrict
{
    public function Create(): void
    {
        parent::Create();
    }

    public function GetCompatibleParents(): string
    {
        return '{"type":"connect","moduleIDs":["{CF4AA9A4-D86A-D71E-4C6D-78099CD7B5A7}"]}';
    }

    public function ReceiveData(string $JSONString): string
    {
        $this->SendDebug(__FUNCTION__, $JSONString, 0);

        return '';
    }

    public function ApplyChanges(): void
    {
        parent::ApplyChanges();
    }
}
