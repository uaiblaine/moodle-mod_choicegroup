s/([ ]+)\$transaction->rollback\(\$e\);/$1\$transaction->allow_commit();\n$1throw \$e;/ or die "s34 did not match";
