<?php

namespace ImageGalleryCMS\Enrichment;

use DateTime;
use PDO;

/**
 * Service for enriching images with web-sourced information
 * Queries Wikipedia and Geonames APIs for contextual data
 */
class WebEnrichmentService
{
    private PDO $db;
    private int $timeout = 5; // 5-second timeout
    private int $cacheExpiryDays = 30;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Enrich an image by its common name
     * Checks cache first, then queries web sources
     */
    public function enrichByCommonName(string $commonName): EnrichmentData
    {
        // Check cache first
        $cached = $this->getCachedEnrichment($commonName);
        if ($cached !== null) {
            return $cached;
        }

        // Query web sources
        $enrichmentData = new EnrichmentData();
        
        // Try BTO first (best for UK birds)
        $btoData = $this->queryBTO($commonName);
        if ($btoData !== null && !empty($btoData['latin_name'])) {
            $enrichmentData->description = $btoData['description'] ?? null;
            $enrichmentData->latinName = $btoData['latin_name'] ?? null;
            $enrichmentData->ukDistribution = $btoData['uk_distribution'] ?? null;
            $enrichmentData->similarSpecies = $btoData['similar_species'] ?? null;
            $enrichmentData->sexualDifferences = $btoData['sexual_differences'] ?? null;
            $enrichmentData->breedingSeason = $btoData['breeding_season'] ?? null;
            $enrichmentData->habitat = $btoData['habitat'] ?? null;
            $enrichmentData->sourceUrl = $btoData['url'] ?? null;
        } else {
            // Fallback to Wikipedia with alternative names
            $wikiData = $this->queryWikipedia($commonName);
            
            // If we got minimal data, try alternative names
            if ($wikiData === null || empty($wikiData['latin_name'])) {
                $alternatives = $this->getAlternativeNames($commonName);
                foreach ($alternatives as $altName) {
                    $wikiData = $this->queryWikipedia($altName);
                    if ($wikiData !== null && !empty($wikiData['latin_name'])) {
                        break;
                    }
                }
            }
            
            if ($wikiData !== null) {
                $enrichmentData->description = $wikiData['description'] ?? null;
                $enrichmentData->latinName = $wikiData['latin_name'] ?? null;
                $enrichmentData->ukDistribution = $wikiData['uk_distribution'] ?? null;
                $enrichmentData->similarSpecies = $wikiData['similar_species'] ?? null;
                $enrichmentData->breedingSeason = $wikiData['breeding_season'] ?? null;
                $enrichmentData->habitat = $wikiData['habitat'] ?? null;
                $enrichmentData->historicalInfo = $wikiData['extract'] ?? null;
                $enrichmentData->sourceUrl = $wikiData['url'] ?? null;
                $enrichmentData->relatedFacts = $wikiData['facts'] ?? [];
            }
        }

        // Cache the result
        $this->cacheResult($commonName, $enrichmentData);

        return $enrichmentData;
    }
    
    /**
     * Query BTO (British Trust for Ornithology) for UK bird information
     */
    private function queryBTO(string $commonName): ?array
    {
        try {
            // Convert common name to BTO URL format (lowercase, spaces to hyphens)
            $urlName = strtolower(str_replace(' ', '-', $commonName));
            $url = "https://www.bto.org/learn/about-birds/birdfacts/{$urlName}";
            
            $response = $this->makeRequest($url);
            if ($response === null || strlen($response) < 1000) {
                return null; // Page not found or too small
            }
            
            $result = [];
            
            // Extract Latin name - look for "Scientific name: <i>Genus species</i>"
            if (preg_match('/Scientific name:\s*<i>([A-Z][a-z]+\s+[a-z]+)<\/i>/is', $response, $matches)) {
                $result['latin_name'] = trim($matches[1]);
            } elseif (preg_match('/Scientific name:\s*<\/td>\s*<td[^>]*>\s*([A-Z][a-z]+\s+[a-z]+)/is', $response, $matches)) {
                $result['latin_name'] = trim($matches[1]);
            } elseif (preg_match('/Scientific name:\s*([A-Z][a-z]+\s+[a-z]+)/i', $response, $matches)) {
                $result['latin_name'] = trim($matches[1]);
            }
            
            // Extract description - look for introduction paragraph
            if (preg_match('/These aquatic birds[^<]*<[^>]*>([^<]+)/is', $response, $matches)) {
                $desc = strip_tags($matches[0]);
                $desc = html_entity_decode($desc, ENT_QUOTES | ENT_HTML5);
                $desc = preg_replace('/\s+/', ' ', $desc);
                $result['description'] = trim($desc);
            } elseif (preg_match('/<p[^>]*>([^<]*(?:bird|species|passerine)[^<]*)<\/p>/is', $response, $matches)) {
                $desc = strip_tags($matches[1]);
                $desc = html_entity_decode($desc, ENT_QUOTES | ENT_HTML5);
                $desc = preg_replace('/\s+/', ' ', $desc);
                if (strlen($desc) > 50) {
                    $result['description'] = trim($desc);
                }
            }
            
            // Extract UK distribution
            if (preg_match('/(?:primarily found|widespread|found year round)[^.]*?(?:Britain|UK|Ireland|England|Scotland|Wales)[^.]*?\./i', $response, $matches)) {
                $dist = strip_tags($matches[0]);
                $dist = html_entity_decode($dist, ENT_QUOTES | ENT_HTML5);
                $dist = preg_replace('/\s+/', ' ', $dist);
                $result['uk_distribution'] = trim($dist);
            }
            
            // Extract habitat
            if (preg_match('/(?:exclusively associated with|habitat)[^.]*?(?:watercourses?|streams?|rivers?|woodland|grassland|wetland|marsh|coast)[^.]*?\./i', $response, $matches)) {
                $habitat = strip_tags($matches[0]);
                $habitat = html_entity_decode($habitat, ENT_QUOTES | ENT_HTML5);
                $habitat = preg_replace('/\s+/', ' ', $habitat);
                $result['habitat'] = trim($habitat);
            }
            
            // Extract breeding season - look for nesting timing or month ranges
            if (preg_match('/Average[^<]*?first clutch laying dates[^<]*?<\/td>[^<]*?<td[^>]*>([^<]+)</is', $response, $matches)) {
                $breeding = strip_tags($matches[1]);
                $breeding = html_entity_decode($breeding, ENT_QUOTES | ENT_HTML5);
                $breeding = preg_replace('/\s+/', ' ', $breeding);
                $result['breeding_season'] = trim($breeding);
            } elseif (preg_match('/(?:laying dates|breeding|nesting)[^<]*?(?:March|April|May|June|July|August|September)[^<.]*(?:to|and|-)[^<.]*?(?:March|April|May|June|July|August|September)/i', $response, $matches)) {
                $breeding = strip_tags($matches[0]);
                $breeding = html_entity_decode($breeding, ENT_QUOTES | ENT_HTML5);
                $breeding = preg_replace('/\s+/', ' ', $breeding);
                $result['breeding_season'] = trim($breeding);
            }
            
            // Extract sexual differences - look for Adult/Male/Female/Juvenile descriptions
            $sexualDiffs = [];
            
            // Pattern 1: "Adult X are..." and "Juveniles X have..."
            if (preg_match('/Adult[^.]*?(?:are|is)[^.]*?\./i', $response, $matches)) {
                $adult = strip_tags($matches[0]);
                $adult = html_entity_decode($adult, ENT_QUOTES | ENT_HTML5);
                $adult = preg_replace('/\s+/', ' ', $adult);
                $sexualDiffs[] = trim($adult);
            }
            
            if (preg_match('/Juveniles?[^.]*?(?:are|have|is)[^.]*?\./i', $response, $matches)) {
                $juv = strip_tags($matches[0]);
                $juv = html_entity_decode($juv, ENT_QUOTES | ENT_HTML5);
                $juv = preg_replace('/\s+/', ' ', $juv);
                $sexualDiffs[] = trim($juv);
            }
            
            // Pattern 2: Look for male/female specific descriptions
            if (preg_match('/(?:male|Male)[^.]*?(?:plumage|appearance|feathers|colou?r)[^.]*?\./i', $response, $matches)) {
                $male = strip_tags($matches[0]);
                $male = html_entity_decode($male, ENT_QUOTES | ENT_HTML5);
                $male = preg_replace('/\s+/', ' ', $male);
                if (!in_array(trim($male), $sexualDiffs)) {
                    $sexualDiffs[] = trim($male);
                }
            }
            
            if (preg_match('/(?:female|Female)[^.]*?(?:plumage|appearance|feathers|colou?r)[^.]*?\./i', $response, $matches)) {
                $female = strip_tags($matches[0]);
                $female = html_entity_decode($female, ENT_QUOTES | ENT_HTML5);
                $female = preg_replace('/\s+/', ' ', $female);
                if (!in_array(trim($female), $sexualDiffs)) {
                    $sexualDiffs[] = trim($female);
                }
            }
            
            if (!empty($sexualDiffs)) {
                $result['sexual_differences'] = implode(' ', $sexualDiffs);
            }
            
            // Add source URL
            $result['url'] = $url;
            
            return !empty($result['latin_name']) ? $result : null;
            
        } catch (\Exception $e) {
            error_log("BTO query error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Get alternative names to try for UK birds
     */
    private function getAlternativeNames(string $commonName): array
    {
        $alternatives = [];
        
        // Common UK bird name mappings
        $nameMap = [
            'Dipper' => ['White-throated Dipper', 'European Dipper'],
            'Wigeon' => ['Eurasian Wigeon', 'European Wigeon'],
            'Robin' => ['European Robin'],
            'Blackbird' => ['Common Blackbird', 'Eurasian Blackbird'],
            'Wren' => ['Eurasian Wren', 'Winter Wren'],
            'Sparrow' => ['House Sparrow'],
            'Crow' => ['Carrion Crow'],
            'Magpie' => ['Eurasian Magpie', 'Common Magpie'],
        ];
        
        // Check if we have a mapping
        if (isset($nameMap[$commonName])) {
            $alternatives = $nameMap[$commonName];
        }
        
        // Also try adding "European" or "Eurasian" prefix if not already there
        if (!preg_match('/^(European|Eurasian|Common|White-throated)\s+/i', $commonName)) {
            $alternatives[] = 'European ' . $commonName;
            $alternatives[] = 'Eurasian ' . $commonName;
            $alternatives[] = 'Common ' . $commonName;
        }
        
        return $alternatives;
    }

    /**
     * Query Wikipedia API for information
     */
    private function queryWikipedia(string $term): ?array
    {
        try {
            // Wikipedia API endpoint - get full page content
            $url = 'https://en.wikipedia.org/w/api.php?' . http_build_query([
                'action' => 'query',
                'format' => 'json',
                'prop' => 'extracts|info',
                'explaintext' => true,
                'exsectionformat' => 'plain',
                'inprop' => 'url',
                'titles' => $term,
                'redirects' => 1
            ]);

            $response = $this->makeRequest($url);
            if ($response === null) {
                return null;
            }

            $data = json_decode($response, true);
            if (!isset($data['query']['pages'])) {
                return null;
            }

            $page = reset($data['query']['pages']);
            
            // Check if page exists (missing pages have negative IDs)
            if (isset($page['missing']) || $page['pageid'] < 0) {
                return null;
            }

            $result = [];
            $fullText = $page['extract'] ?? '';
            
            // Extract description (first paragraph)
            if (!empty($fullText)) {
                $paragraphs = explode("\n\n", $fullText);
                $result['description'] = trim($paragraphs[0] ?? '');
                $result['extract'] = $fullText;
                
                // Extract species-specific information
                $result['latin_name'] = $this->extractLatinName($fullText);
                $result['uk_distribution'] = $this->extractUKDistribution($fullText);
                $result['similar_species'] = $this->extractSimilarSpecies($fullText);
                $result['breeding_season'] = $this->extractBreedingSeason($fullText);
                $result['habitat'] = $this->extractHabitat($fullText);
            }

            // Get URL
            if (isset($page['fullurl'])) {
                $result['url'] = $page['fullurl'];
            }

            // Extract some facts from the text
            if (!empty($fullText)) {
                $result['facts'] = $this->extractFacts($fullText);
            }

            return $result;
        } catch (\Exception $e) {
            // Log error but don't fail
            error_log("Wikipedia API error: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Extract Latin/scientific name from Wikipedia text
     */
    private function extractLatinName(string $text): ?string
    {
        // Pattern 1: Look for binomial name format "Genus species" in parentheses in first paragraph
        // Example: "The tufted duck (or tufted pochard) (Aythya fuligula) is a small diving duck"
        if (preg_match('/\(([A-Z][a-z]+\s+[a-z]+)\)\s+is\s+a/i', $text, $matches)) {
            return $matches[1];
        }
        
        // Pattern 2: Look for "binomial name" followed by Latin name
        if (preg_match('/binomial\s+name\s*\n*\s*([A-Z][a-z]+\s+[a-z]+)/i', $text, $matches)) {
            return $matches[1];
        }
        
        // Pattern 3: Look for scientific classification pattern
        if (preg_match('/Species:\s*\n*\s*[A-Z]\.\s+([a-z]+)/i', $text, $matches)) {
            // Try to find the genus from the text
            if (preg_match('/Genus:\s*\n*\s*([A-Z][a-z]+)/i', $text, $genusMatch)) {
                return $genusMatch[1] . ' ' . $matches[1];
            }
        }
        
        // Pattern 4: Look for "Anas fuligula" or similar in first paragraph
        $firstPara = explode("\n", $text)[0] ?? '';
        if (preg_match('/\(([A-Z][a-z]+\s+[a-z]+)\)/', $firstPara, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
    
    /**
     * Extract UK distribution information
     */
    private function extractUKDistribution(string $text): ?string
    {
        $distribution = [];
        
        // Pattern 1: Look for "all year in the British Isles" type mentions
        if (preg_match('/(?:all year|year-round|resident)\s+in\s+(?:the\s+)?(?:British Isles|UK|Britain)[^.]*\./i', $text, $matches)) {
            $distribution[] = trim($matches[0]);
        }
        
        // Pattern 2: Look for "overwinter in" mentions
        if (preg_match('/overwinter\s+in[^.]*?(?:British Isles|UK|Britain|England|Scotland|Wales)[^.]*\./i', $text, $matches)) {
            $distribution[] = trim($matches[0]);
        }
        
        // Pattern 3: Look for breeding/wintering distribution
        if (preg_match('/(?:breeds?|breeding|winters?|wintering)[^.]*?(?:throughout|in|across)[^.]*?(?:British Isles|UK|Britain|England|Scotland|Wales)[^.]*\./i', $text, $matches)) {
            $distribution[] = trim($matches[0]);
        }
        
        // Pattern 4: Look for "found in" or "occurs in" UK
        if (preg_match('/(?:found|occurs?|distributed|common|widespread)\s+(?:in|throughout|across)[^.]*?(?:British Isles|UK|Britain|England|Scotland|Wales)[^.]*\./i', $text, $matches)) {
            $distribution[] = trim($matches[0]);
        }
        
        // Pattern 5: Look for distribution section with UK mentions
        if (preg_match('/Distribution[^.]*?(?:British Isles|UK|Britain)[^.]*\./is', $text, $matches)) {
            $distribution[] = trim($matches[0]);
        }
        
        if (!empty($distribution)) {
            $distribution = array_unique($distribution);
            return implode(' ', array_slice($distribution, 0, 2));
        }
        
        // Fallback: If no specific UK info, check if it mentions British Isles at all
        if (preg_match('/British Isles/i', $text)) {
            return 'Found in the British Isles';
        }
        
        return null;
    }
    
    /**
     * Extract similar species information
     */
    private function extractSimilarSpecies(string $text): ?string
    {
        $similar = [];
        
        // Pattern 1: "The only ducks that are similar are X and Y"
        if (preg_match('/(?:only|similar)\s+(?:ducks?|birds?|species)\s+(?:that\s+)?(?:are|is)\s+(?:similar|like)\s+(?:are|is)\s+(?:the\s+)?([^,]+(?:,\s*[^,]+)*)[,.]/', $text, $matches)) {
            $speciesList = preg_split('/,\s*(?:and\s+)?|\s+and\s+/', $matches[1]);
            foreach ($speciesList as $species) {
                $species = trim($species);
                if (strlen($species) > 3 && strlen($species) < 50) {
                    $similar[] = $species;
                }
            }
        }
        
        // Pattern 2: "distinguished from X" or "apart from X" - get just species name
        if (preg_match_all('/(?:distinguished from|apart from|except for)\s+(?:the\s+)?([A-Z][a-z]+\s+[a-z]+)(?:\s|,|\.)/i', $text, $matches)) {
            foreach ($matches[1] as $species) {
                $species = trim($species);
                if (strlen($species) > 3 && strlen($species) < 50 && !in_array($species, $similar)) {
                    $similar[] = $species;
                }
            }
        }
        
        // Pattern 3: "confused with X" - but not "similar to that of"
        if (preg_match_all('/(?:confused with|resembles?)\s+(?:the\s+)?(?:female\s+|male\s+)?([A-Z][a-z]+\s+[a-z]+)(?:\s|,|\.)/i', $text, $matches)) {
            foreach ($matches[1] as $species) {
                $species = trim($species);
                if (strlen($species) > 3 && strlen($species) < 50 && !in_array($species, $similar)) {
                    $similar[] = $species;
                }
            }
        }
        
        // Pattern 4: "plumage similar to that of a X" - extract just X
        if (preg_match('/plumage\s+similar\s+to\s+that\s+of\s+(?:a|an|the)\s+(?:female\s+|male\s+)?([A-Z][a-z]+\s+[a-z]+)/i', $text, $matches)) {
            $species = trim($matches[1]);
            if (!in_array($species, $similar)) {
                $similar[] = $species;
            }
        }
        
        // Pattern 5: "lack the tuft" - extract species mentioned before this
        if (preg_match('/(?:the\s+)?([A-Z][a-z]+\s+[a-z]+)\s+(?:and|,)\s+([A-Z][a-z]+\s+[a-z]+)[^.]*?lack\s+the/i', $text, $matches)) {
            $similar[] = trim($matches[1]);
            $similar[] = trim($matches[2]);
        }
        
        if (!empty($similar)) {
            $similar = array_unique($similar);
            // Filter out common words and geographic locations
            $similar = array_filter($similar, function($s) {
                $lower = strtolower($s);
                return !in_array($lower, ['species', 'ducks', 'birds', 'other', 'most other', 'four corners', 'southern appalachians'])
                    && !preg_match('/\b(corners|appalachians|district|pennines)\b/i', $s);
            });
            
            if (!empty($similar)) {
                return implode(', ', array_slice($similar, 0, 3));
            }
        }
        
        return null;
    }
    
    /**
     * Extract breeding season information
     */
    private function extractBreedingSeason(string $text): ?string
    {
        // Pattern 1: "breeding takes place between X and Y"
        if (preg_match('/breeding\s+takes\s+place\s+between\s+([^.]+)/i', $text, $matches)) {
            return trim($matches[1]);
        }
        
        // Pattern 2: "breeds from X to Y" or "breeds in X"
        if (preg_match('/breeds?\s+(?:from|in)\s+([A-Z][a-z]+(?:\s+[A-Z][a-z]+)?)\s+(?:to|and|until|-)\s+(?:the\s+end\s+of\s+)?([A-Z][a-z]+)/i', $text, $matches)) {
            return trim($matches[1]) . ' to ' . trim($matches[2]);
        }
        
        // Pattern 3: "breeds in the X areas" - extract region
        if (preg_match('/breeds?\s+in\s+the\s+([^.]+?)\s+areas/i', $text, $matches)) {
            return 'Breeds in ' . trim($matches[1]) . ' areas';
        }
        
        // Pattern 4: "breeding season" followed by months
        if (preg_match('/(?:breeding|nesting)\s+season[:\s]+([A-Z][a-z]+(?:\s+(?:to|and|-)\s+[A-Z][a-z]+)?)/i', $text, $matches)) {
            return trim($matches[1]);
        }
        
        // Pattern 5: "eggs laid in X" or "nests in X"
        if (preg_match('/(?:eggs?\s+(?:laid|hatch)|nests?)\s+(?:in|during)\s+([A-Z][a-z]+(?:\s+(?:to|and|-|through)\s+[A-Z][a-z]+)?)/i', $text, $matches)) {
            return trim($matches[1]);
        }
        
        // Pattern 6: Look for month ranges in breeding context
        if (preg_match('/(?:May|June|July|August|April|March)[^.]*?(?:breeding|nesting|eggs)/i', $text, $matches)) {
            if (preg_match('/([A-Z][a-z]+)\s+(?:to|and|-|through)\s+([A-Z][a-z]+)/i', $matches[0], $monthMatch)) {
                return trim($monthMatch[1]) . ' to ' . trim($monthMatch[2]);
            }
        }
        
        return null;
    }
    
    /**
     * Extract habitat information
     */
    private function extractHabitat(string $text): ?string
    {
        $habitats = [];
        
        // Pattern 1: "is a bird of X" or "bird of X"
        if (preg_match('/(?:is\s+a\s+)?bird\s+of\s+([^.]+)\./i', $text, $matches)) {
            $habitats[] = trim($matches[1]);
        }
        
        // Pattern 2: "breeding habitat is X"
        if (preg_match('/(?:breeding\s+)?habitat\s+is\s+([^.]+)\./i', $text, $matches)) {
            $habitat = trim($matches[1]);
            // Avoid duplicating UK distribution info
            if (!preg_match('/Scotland|England|Wales|Ireland|Britain|UK/i', $habitat)) {
                $habitats[] = $habitat;
            }
        }
        
        // Pattern 3: "found on X" or "found in X" (habitat-specific)
        if (preg_match('/(?:found|occurs)\s+(?:on|in)\s+([^.]*?(?:wetlands?|lagoons?|shorelines?|ponds?|lakes?|marshes?|grasslands?|rivers?)[^.]*)\./i', $text, $matches)) {
            $habitats[] = trim($matches[1]);
        }
        
        // Pattern 4: "nests on X" or "feeds by X"
        if (preg_match('/(?:nests?|feeds?)\s+(?:on|by|in)\s+([^.]+)\./i', $text, $matches)) {
            $habitat = trim($matches[1]);
            // Only include if it mentions habitat keywords
            if (preg_match('/ground|water|vegetation|wetland|marsh|grass|tree/i', $habitat)) {
                $habitats[] = $habitat;
            }
        }
        
        // Pattern 5: "They are found X"
        if (preg_match('/They\s+are\s+(?:also\s+)?found\s+(?:on|in)\s+([^.]+)\./i', $text, $matches)) {
            $habitat = trim($matches[1]);
            // Avoid UK distribution info
            if (!preg_match('/Scotland|England|Wales|Ireland|Britain|UK|winter|breeding/i', $habitat)) {
                $habitats[] = $habitat;
            }
        }
        
        if (!empty($habitats)) {
            $habitats = array_unique($habitats);
            return implode('. ', array_slice($habitats, 0, 2));
        }
        
        return null;
    }

    /**
     * Query Geonames API for location data
     */
    private function queryGeonames(string $term): ?array
    {
        try {
            // Geonames search endpoint (using demo account)
            // In production, use a proper Geonames account
            $url = 'http://api.geonames.org/searchJSON?' . http_build_query([
                'q' => $term,
                'maxRows' => 1,
                'username' => 'demo', // Replace with actual username in production
                'style' => 'FULL'
            ]);

            $response = $this->makeRequest($url);
            if ($response === null) {
                return null;
            }

            $data = json_decode($response, true);
            if (!isset($data['geonames']) || empty($data['geonames'])) {
                return null;
            }

            $place = $data['geonames'][0];
            $result = [];

            // Build location string
            $locationParts = [];
            if (isset($place['name'])) {
                $locationParts[] = $place['name'];
            }
            if (isset($place['adminName1'])) {
                $locationParts[] = $place['adminName1'];
            }
            if (isset($place['countryName'])) {
                $locationParts[] = $place['countryName'];
            }
            
            if (!empty($locationParts)) {
                $result['location'] = implode(', ', $locationParts);
            }

            // Add description if available
            if (isset($place['fcodeName'])) {
                $result['description'] = $place['fcodeName'];
            }

            return $result;
        } catch (\Exception $e) {
            // Log error but don't fail
            error_log("Geonames API error: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Make HTTP request with timeout
     */
    private function makeRequest(string $url): ?string
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'ImageGalleryCMS/1.0');

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            return null;
        }

        return $response;
    }

    /**
     * Extract interesting facts from text
     */
    private function extractFacts(string $text): array
    {
        $facts = [];
        
        // Split into sentences
        $sentences = preg_split('/(?<=[.!?])\s+/', $text);
        
        // Take up to 3 interesting sentences (skip the first one as it's the description)
        $count = 0;
        foreach (array_slice($sentences, 1) as $sentence) {
            if ($count >= 3) break;
            
            // Filter out very short sentences
            if (strlen($sentence) > 30) {
                $facts[] = trim($sentence);
                $count++;
            }
        }

        return $facts;
    }

    /**
     * Get cached enrichment data
     */
    private function getCachedEnrichment(string $commonName): ?EnrichmentData
    {
        $stmt = $this->db->prepare(
            "SELECT cached_data, cached_at, expires_at 
             FROM enrichment_cache 
             WHERE common_name = ? AND expires_at > NOW()"
        );
        $stmt->execute([$commonName]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $data = json_decode($row['cached_data'], true);
        
        return new EnrichmentData(
            $data['description'] ?? null,
            $data['location'] ?? null,
            $data['historicalInfo'] ?? null,
            $data['relatedFacts'] ?? [],
            $data['sourceUrl'] ?? null,
            new DateTime($row['cached_at']),
            $data['latinName'] ?? null,
            $data['ukDistribution'] ?? null,
            $data['similarSpecies'] ?? null,
            $data['breedingSeason'] ?? null,
            $data['habitat'] ?? null
        );
    }

    /**
     * Cache enrichment result
     */
    private function cacheResult(string $commonName, EnrichmentData $data): void
    {
        try {
            $cachedData = json_encode([
                'description' => $data->description,
                'location' => $data->location,
                'historicalInfo' => $data->historicalInfo,
                'relatedFacts' => $data->relatedFacts,
                'sourceUrl' => $data->sourceUrl,
                'latinName' => $data->latinName,
                'ukDistribution' => $data->ukDistribution,
                'similarSpecies' => $data->similarSpecies,
                'breedingSeason' => $data->breedingSeason,
                'habitat' => $data->habitat
            ]);

            $expiresAt = (new DateTime())->modify("+{$this->cacheExpiryDays} days");

            // Use INSERT ... ON DUPLICATE KEY UPDATE for upsert
            $stmt = $this->db->prepare(
                "INSERT INTO enrichment_cache (common_name, cached_data, cached_at, expires_at)
                 VALUES (?, ?, NOW(), ?)
                 ON DUPLICATE KEY UPDATE 
                    cached_data = VALUES(cached_data),
                    cached_at = NOW(),
                    expires_at = VALUES(expires_at)"
            );
            $stmt->execute([
                $commonName,
                $cachedData,
                $expiresAt->format('Y-m-d H:i:s')
            ]);
        } catch (\Exception $e) {
            // Log error but don't fail
            error_log("Cache write error: " . $e->getMessage());
        }
    }
}
