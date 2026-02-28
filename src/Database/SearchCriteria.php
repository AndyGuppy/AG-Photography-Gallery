<?php

namespace ImageGalleryCMS\Database;

use DateTime;

/**
 * Search criteria for media queries
 */
class SearchCriteria
{
    public ?string $commonName = null;
    public ?string $mediaType = null;
    public ?DateTime $uploadedAfter = null;
    public ?DateTime $uploadedBefore = null;
    public ?bool $hasGps = null;
    public int $page = 1;
    public int $pageSize = 20;
    public string $sortBy = 'upload_timestamp';
    public string $sortOrder = 'DESC';

    public function __construct(array $params = [])
    {
        foreach ($params as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
}
