# Take a visitor's "Keep" for an answer of the account that logs in.
s/if \(self::is_kept_for_account\(\)\) \{\s*self::keep\(\);/if (self::is_kept_for_account() || (\$isfirst && \$visit['answer'] === self::KEEP)) {\n            self::keep();/;
