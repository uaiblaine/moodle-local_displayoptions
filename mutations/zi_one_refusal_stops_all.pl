# Let one refused option stop the login's first page.
s/catch \(\\moodle_exception\)/catch (\\DivisionByZeroError)/;
