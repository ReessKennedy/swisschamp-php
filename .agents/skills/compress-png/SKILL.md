---
name: compress-png
description: Use pngquant to shrink a static PNG with Swiss Champ PHP while keeping the original.
---

Check that PHP 8.1+ and pngquant are on PATH. Use only for static PNGs where
lossy palette reduction is acceptable. Skip animated PNGs and requests for
lossless compression.

From the repository root, run `php champ.php` and select **4. Compress PNG**.
Enter the requested path. Review the destination and confirm with `y` only
for the requested file. Leave any existing output intact. Report the saved
path and byte savings, or explain why no copy was created.
