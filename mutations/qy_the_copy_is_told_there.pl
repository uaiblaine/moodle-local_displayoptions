# The page of the question tells about the copy of a login, which the next page then does not.
s/!\$isvisitor && !\$this->data\['startsover'\] && login::take_notice/!\$isvisitor \&\& login::take_notice/;
