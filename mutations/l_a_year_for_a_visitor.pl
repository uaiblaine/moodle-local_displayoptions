# Leave a visitor's choice for as long as the engine wrote it.
s/is_kept_for_visitor\(\) \? self::DAYS \* DAYSECS : 0;/is_kept_for_visitor() ? self::DAYS * DAYSECS : YEARSECS;/;
