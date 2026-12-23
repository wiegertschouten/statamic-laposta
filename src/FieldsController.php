<?php

namespace WiegertSchouten\Laposta;

use RuntimeException;

class FieldsController
{
    public function __invoke(LapostaClient $client, $form, string $list)
    {
        try {
            return $client->fields($list);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }
    }
}
