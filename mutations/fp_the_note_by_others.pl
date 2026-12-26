# Whoever may edit a profile may write the note.
s/(question::PREFERENCE => \[.*?'permissioncallback' => )\$isown/$1fn() => true/s;
