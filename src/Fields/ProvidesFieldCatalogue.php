<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Fields;

interface ProvidesFieldCatalogue
{
    /**
     * @return list<FieldDefinition>
     */
    public function fieldCatalogue(): array;
}
