# Copy everything in the cookie, whoever chose it.
s/array_intersect_key\(\$choice \?\? \[\], array_flip\(\$changed\)\)/\$choice ?? []/;
