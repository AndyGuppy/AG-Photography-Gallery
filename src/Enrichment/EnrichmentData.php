<?php

namespace ImageGalleryCMS\Enrichment;

use DateTime;

/**
 * Data class for web enrichment information
 */
class EnrichmentData
{
    public ?string $description;
    public ?string $latinName;
    public ?string $ukDistribution;
    public ?string $similarSpecies;
    public ?string $sexualDifferences;
    public ?string $breedingSeason;
    public ?string $habitat;
    public ?string $location;
    public ?string $historicalInfo;
    public array $relatedFacts;
    public ?string $sourceUrl;
    public DateTime $fetchedAt;

    public function __construct(
        ?string $description = null,
        ?string $location = null,
        ?string $historicalInfo = null,
        array $relatedFacts = [],
        ?string $sourceUrl = null,
        ?DateTime $fetchedAt = null,
        ?string $latinName = null,
        ?string $ukDistribution = null,
        ?string $similarSpecies = null,
        ?string $sexualDifferences = null,
        ?string $breedingSeason = null,
        ?string $habitat = null
    ) {
        $this->description = $description;
        $this->latinName = $latinName;
        $this->ukDistribution = $ukDistribution;
        $this->similarSpecies = $similarSpecies;
        $this->sexualDifferences = $sexualDifferences;
        $this->breedingSeason = $breedingSeason;
        $this->habitat = $habitat;
        $this->location = $location;
        $this->historicalInfo = $historicalInfo;
        $this->relatedFacts = $relatedFacts;
        $this->sourceUrl = $sourceUrl;
        $this->fetchedAt = $fetchedAt ?? new DateTime();
    }

    public function hasData(): bool
    {
        return $this->description !== null 
            || $this->latinName !== null
            || $this->ukDistribution !== null
            || $this->similarSpecies !== null
            || $this->sexualDifferences !== null
            || $this->breedingSeason !== null
            || $this->habitat !== null
            || $this->location !== null 
            || $this->historicalInfo !== null 
            || !empty($this->relatedFacts);
    }
}
