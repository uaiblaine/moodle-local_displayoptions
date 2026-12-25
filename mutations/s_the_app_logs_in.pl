# Take a page the app opens for a login.
s/if \(!isguestuser\(\) && !\$isapp\)/if (!isguestuser())/;
