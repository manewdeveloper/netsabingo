<?php
// Clean import script that removes foreign keys from SQL file
$backupFile = 'backups/bingowebsite.sql';
$cleanFile = 'backups/bingowebsite_clean.sql';

echo "Reading backup file...\n";
$sql = file_get_contents($backupFile);

if (!$sql) {
    die("Could not read backup file\n");
}

// Remove foreign key constraints from CREATE TABLE statements
$sql = preg_replace('/,\s*CONSTRAINT\s+[^,]+FOREIGN\s+KEY\s*\([^)]+\)\s*REFERENCES\s+[^,]+/i', '', $sql);

// Remove standalone ALTER TABLE statements that add foreign keys
$sql = preg_replace('/ALTER\s+TABLE\s+[^;]+ADD\s+CONSTRAINT[^;]+;/i', '', $sql);

// Clean up multiple consecutive empty lines
$sql = preg_replace('/\n\s*\n\s*\n/', "\n\n", $sql);

echo "Writing cleaned SQL file...\n";
file_put_contents($cleanFile, $sql);

echo "Cleaned SQL file created: $cleanFile\n";
echo "Now you can import it with:\n";
echo "mysql -u root bingowebsite < $cleanFile\n\n";

echo "After import, run this to check tables:\n";
echo "mysql -u root -e \"USE bingowebsite; SHOW TABLES;\"\n";
?>