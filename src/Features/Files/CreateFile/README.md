# Create a file

Choose **Files → Create a file** in the menu, or run `champ files create --path PATH --yes`.

Provide the destination path including its file name. A relative path starts in the current working directory. The parent folder must already exist. Champ creates an empty file and refuses to replace an existing file, folder, or symlink. The menu previews the resolved destination and asks before creating it; the direct command requires `--yes`.
