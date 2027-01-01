-- Migration 043: Fix broken image URLs pointing at the dead printo-s3.mobimedia.ai domain.
-- That host no longer resolves (DNS failure). The same objects are still served from
-- printo-s3.dietpixels.net, verified to return 200 for every affected path.

UPDATE categories
SET image = REPLACE(image, 'printo-s3.mobimedia.ai', 'printo-s3.dietpixels.net')
WHERE image LIKE '%mobimedia%';

UPDATE page_sections
SET image_path = REPLACE(image_path, 'printo-s3.mobimedia.ai', 'printo-s3.dietpixels.net')
WHERE image_path LIKE '%mobimedia%';

UPDATE product_images
SET image_url = REPLACE(image_url, 'printo-s3.mobimedia.ai', 'printo-s3.dietpixels.net')
WHERE image_url LIKE '%mobimedia%';

UPDATE products
SET thumbnail_image = REPLACE(thumbnail_image, 'printo-s3.mobimedia.ai', 'printo-s3.dietpixels.net')
WHERE thumbnail_image LIKE '%mobimedia%';
