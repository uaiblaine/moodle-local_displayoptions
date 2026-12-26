# The script of the page is not told to start over.
s/\$data\['startsover'\] = \$page->pagetype === question::PAGE_TYPE;/\$data['startsover'] = false;/;
