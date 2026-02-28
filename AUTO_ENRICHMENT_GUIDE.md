# Automatic Species Enrichment Guide

## Overview

The WebEnrichmentService now automatically fetches comprehensive species information from Wikipedia when you upload wildlife images. This includes:

- **Latin Name** - Scientific/binomial name
- **UK Distribution** - Where the species can be found in the UK
- **Similar Species** - Other species that may be confused with this one
- **Breeding Season** - Typical breeding months
- **Habitat** - Preferred environments

## How It Works

### 1. Automatic Enrichment on Upload

When you upload an image with a common name (e.g., "Eurasian Jay"), the system:

1. Checks if enrichment data is cached (30-day cache)
2. If not cached, queries Wikipedia API for the species
3. Extracts relevant information using intelligent text parsing
4. Saves all data to the database
5. Caches the result for future uploads

### 2. Data Extraction Methods

The service uses sophisticated pattern matching to extract:

#### Latin Name
- Looks for scientific names in parentheses: `(Genus species)`
- Searches for "scientific name" or "binomial name" labels
- Validates format (capitalized genus + lowercase species)

#### UK Distribution
- Finds mentions of UK, Britain, England, Scotland, Wales
- Extracts sentences about distribution, range, and population
- Captures location-specific habitat information

#### Similar Species
- Identifies phrases like "similar to", "confused with", "resembles"
- Extracts species names that may cause identification confusion
- Lists up to 3 similar species

#### Breeding Season
- Looks for breeding/nesting season mentions
- Finds egg-laying or birth timeframes
- Extracts month ranges (e.g., "April to July")

#### Habitat
- Identifies habitat descriptions (woodland, grassland, wetland, etc.)
- Extracts preferred environment information
- Captures up to 2 habitat sentences

## Testing the Enrichment

### Run the Test Script

```bash
# From Docker container
docker exec -it dev-php php /var/www/AG_Gallery/AG_Photography/test_enrichment.php

# Or from Windows (if PHP is installed locally)
php php/AG_Gallery/AG_Photography/test_enrichment.php
```

This will test enrichment for common UK species:
- Eurasian Jay
- European Robin
- Red Fox
- Grey Squirrel
- Common Buzzard

### Example Output

```
Fetching data for: Eurasian Jay
--------------------------------------------------
✓ Data found!

Latin Name: Garrulus glandarius

Description:
The Eurasian jay is a species of bird occurring over a vast region
from Western Europe and north-west Africa to the Indian Subcontinent
and further to the eastern seaboard of Asia and down into south-east
Asia.

UK Distribution:
Found throughout England, Wales and southern Scotland in deciduous
and mixed woodland. Common in parks and large gardens.

Habitat:
Inhabits deciduous and mixed woodland, parks, and large gardens with
mature trees. Prefers oak woodland for acorn availability.

Similar Species:
Can be confused with Siberian Jay in northern regions

Breeding Season: April to July

Source: https://en.wikipedia.org/wiki/Eurasian_jay
```

## Usage in Your Application

### When Uploading Images

1. Go to **Admin → Upload**
2. Select your wildlife image
3. Enter the **Common Name** (e.g., "Red Fox", "European Robin")
4. Upload the image

The system will automatically:
- Extract EXIF data
- Fetch species information from Wikipedia
- Save all enrichment data to the database
- Display it on the public media page

### Viewing Enriched Data

1. Go to the **Gallery**
2. Click on any wildlife image
3. See the comprehensive species information in the sidebar:
   - Latin name (in italic with accent color)
   - Description
   - UK Distribution
   - Habitat
   - Similar Species
   - Breeding Season

### Manual Re-enrichment

If you want to refresh the data for an existing image:

1. Go to **Admin → Media Library**
2. Click **Edit** on the image
3. Click **Re-fetch Enrichment** button
4. The system will query Wikipedia again and update all fields

## Customization

### Adjusting Cache Duration

Edit `src/Enrichment/WebEnrichmentService.php`:

```php
private int $cacheExpiryDays = 30; // Change to desired days
```

### Adjusting API Timeout

```php
private int $timeout = 5; // Change to desired seconds
```

### Adding More Data Sources

You can extend the service to query additional APIs:

1. Add a new method like `queryBirdLife()` or `queryRSPB()`
2. Call it in `enrichByCommonName()`
3. Merge the results with Wikipedia data

## Troubleshooting

### No Data Found

**Possible causes:**
- Species name not found on Wikipedia
- Wikipedia page doesn't contain expected information
- Network/API timeout

**Solutions:**
- Try alternative common names (e.g., "Red Fox" vs "Fox")
- Check Wikipedia manually to verify page exists
- Manually edit the enrichment data in admin panel

### Incorrect Data Extracted

**Possible causes:**
- Wikipedia page structure differs from expected format
- Species information not in standard sections

**Solutions:**
- Manually correct the data in admin panel
- Report the issue for pattern improvement
- Add custom extraction rules for specific species

### Cache Not Updating

**To clear cache:**

```sql
-- Clear all cache
DELETE FROM enrichment_cache;

-- Clear specific species
DELETE FROM enrichment_cache WHERE common_name = 'Eurasian Jay';

-- Clear expired cache only
DELETE FROM enrichment_cache WHERE expires_at < NOW();
```

## API Rate Limits

### Wikipedia API
- No strict rate limits for reasonable use
- Recommended: Max 200 requests per second
- Our implementation: 1 request per upload (cached for 30 days)

### Best Practices
- Don't disable caching
- Don't make rapid successive uploads of the same species
- The 5-second timeout prevents hanging requests

## Data Quality

### High Quality Sources
Species with detailed Wikipedia articles will have:
- ✓ Complete Latin names
- ✓ Comprehensive UK distribution
- ✓ Detailed habitat information
- ✓ Similar species comparisons
- ✓ Breeding season data

### Limited Data Sources
Some species may have:
- ✗ Partial information
- ✗ Missing UK-specific data
- ✗ Generic habitat descriptions

In these cases, you can manually enhance the data through the admin panel.

## Manual Enhancement

For species with incomplete automatic enrichment:

1. **Admin → Media Library → Edit**
2. Scroll to **Species Information** section
3. Fill in or enhance:
   - Latin Name
   - UK Distribution
   - Similar Species
   - Breeding Season
   - Habitat
4. Click **Save**

Manual edits are preserved and won't be overwritten by re-enrichment unless you explicitly click "Re-fetch Enrichment".

## Future Enhancements

Potential improvements:
- Integration with RSPB (Royal Society for the Protection of Birds) API
- BirdLife International data
- iNaturalist observations
- Seasonal migration patterns
- Conservation status
- Diet and behavior information
- Call/song recordings

## Example Species Names

For best results, use these naming conventions:

### Birds
- "Eurasian Jay" (not just "Jay")
- "European Robin" (not just "Robin")
- "Common Buzzard" (not just "Buzzard")
- "Great Tit" (not just "Tit")

### Mammals
- "Red Fox" (not just "Fox")
- "European Badger" (not just "Badger")
- "Grey Squirrel" (not just "Squirrel")

### Insects
- "Peacock Butterfly" (not just "Peacock")
- "Seven-spot Ladybird" (not just "Ladybird")

Using full, specific common names improves Wikipedia match accuracy.

## Support

For issues or questions about automatic enrichment:
- Check the Wikipedia page manually
- Review the test_enrichment.php output
- Check application logs for API errors
- Verify database has enrichment_data and enrichment_cache tables

---

**Developed by Andy Guppy (The Disabled Developer)**
Wildlife & Nature Photography CMS
