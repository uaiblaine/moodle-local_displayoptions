# The page is for whoever knows its address.
s/\$next = question::next\(\);/\$next = question::next() ?? new moodle_url('\/');/;
