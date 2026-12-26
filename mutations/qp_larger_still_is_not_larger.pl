# Text larger than the box's leaves the box without its tick.
s/return \$id === 'size' \? \(int\) \$value >= \(int\) \$wanted : /return /;
