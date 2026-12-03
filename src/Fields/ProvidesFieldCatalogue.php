<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Fields;

interface ProvidesFieldCatalogue
{
    /**
     * @return list<FieldDefinition>
     */
    public function fieldCatalogue(): array;
}
