# Make the mark from the account alone.
s/hash_hmac\('sha256', 'device-' \. \$USER->id, \$secret\)/hash('sha256', 'device-' . \$USER->id)/;
