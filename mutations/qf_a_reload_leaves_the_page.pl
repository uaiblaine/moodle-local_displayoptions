# A page loaded again sends the person on.
s/if \(!\$boxes \|\| self::was_shown\(\)\) \{\s*return \$boxes;/if (!\$boxes || self::was_shown()) {\n            return [];/;
