# The question is on with any value but "off".
s/in_array\(get_config\('local_displayoptions', 'question'\), \$on, true\)/get_config('local_displayoptions', 'question') !== self::OFF/;
