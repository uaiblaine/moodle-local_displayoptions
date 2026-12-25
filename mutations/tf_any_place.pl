# Keep whatever height a page sends.
s/min\(self::LOWEST, max\(self::HIGHEST, \(int\) \$parts\[2\]\)\)/(int) \$parts[2]/;
