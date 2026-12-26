# A box without its tick writes the value the engine is built with.
s/\$isticked \? \$value : preferences::site_default\(\$id\)/\$isticked ? \$value : '100'/;
