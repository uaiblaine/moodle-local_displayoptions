# Read a cookie the engine does not.
s/\$cookie !== null && strlen\(\$cookie\) <= self::COOKIE_MAX/\$cookie !== null/;
