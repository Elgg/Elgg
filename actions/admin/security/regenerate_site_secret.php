<?php

// if you cancel this even you should present a message to the user
if (!elgg()->events->triggerSequence('regenerate_site_secret', 'system', null, function() {
	_elgg_services()->siteSecret->regenerate();
	_elgg_services()->systemCache->clear();
})) {
	return elgg_ok_response('', elgg_echo('admin:site:secret:prevented'));
}

return elgg_ok_response('', elgg_echo('admin:site:secret:regenerated'));
