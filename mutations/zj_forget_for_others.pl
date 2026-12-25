# Forget what somebody else kept.
s/if \(!self::is_kept_for_account\(\)\) \{\s*return false;\s*\}\s*(self::cookies\(\)->remove\(self::KEPT\);)/\$1/;
