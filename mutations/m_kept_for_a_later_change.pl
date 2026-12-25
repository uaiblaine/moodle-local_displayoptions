# Take an earlier "Keep" for an answer about what was changed since.
s/\$owner === null \|\| \$visit\['changed'\]/\$owner === null/;
s/return in_array\(self::cookies\(\)->get\(self::KEPT\), \[self::VISITOR, \$owner \. '-' \. self::digest\(\)\], true\);/return true;/;
