# Keep whatever is in the cookie, agreed to or not.
s/return in_array\(self::cookies\(\)->get\(self::KEPT\), \[self::VISITOR, \$owner \. '-' \. self::digest\(\)\], true\);/return true;/;
