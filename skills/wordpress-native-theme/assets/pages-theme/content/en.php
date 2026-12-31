<?php
return array(
	'meta'    => array(
		'label'  => 'Search results',
		'toggle' => false,
		'fields' => array(
			'title'       => array( 'Title of the home page', 'Brand: what it is, where it is' ),
			'description' => array( 'Description of the home page', 'One sentence for search results.' ),
		),
	),
	'hero'    => array(
		'label'  => 'Opening',
		'fields' => array(
			'title'  => array( 'Main heading', 'Say what this is.' ),
			'lead'   => array( 'Text', 'One sentence that says it plainly.' ),
			'button' => array( 'Button', 'Get in touch' ),
			'link'   => array( 'Button address', '#contact', 'link' ),
			'photo'  => array( 'Photo', 'hero.svg', 'image', 'What the picture shows' ),
		),
	),
	'about'   => array(
		'label'  => 'About',
		'menu'   => 'About',
		'fields' => array(
			'title' => array( 'Heading', 'Who is behind it.' ),
			'text'  => array( 'Text', 'Two or three sentences with facts.' ),
		),
	),
	'news'    => array(
		'label'  => 'Latest posts',
		'fields' => array(
			'title' => array( 'Heading', 'From the journal.' ),
			'all'   => array( 'Link text', 'All posts' ),
		),
	),
	'contact' => array(
		'label'  => 'Contact',
		'menu'   => 'Contact',
		'fields' => array(
			'title'   => array( 'Heading', 'Write to us.' ),
			'name'    => array( 'Form label', 'Name' ),
			'email'   => array( 'Form label', 'Email' ),
			'phone'   => array( 'Form label', 'Phone (optional)' ),
			'message' => array( 'Form label', 'Message' ),
			'consent' => array( 'Consent', 'You may use my details to answer this message.' ),
			'send'    => array( 'Button', 'Send' ),
			'ok'      => array( 'After sending', 'Thank you, your message is in.' ),
			'fail'    => array( 'If it fails', 'Could not be sent. Please try again.' ),
		),
	),
	'words'   => array(
		'label'  => 'Small texts',
		'toggle' => false,
		'fields' => array(
			'skip'      => array( 'Skip link', 'Skip to content' ),
			'menu'      => array( 'Menu button', 'Menu' ),
			'blog'      => array( 'Post list heading', 'Journal' ),
			'search'    => array( 'Search heading', 'Results for' ),
			'nothing'   => array( 'Empty list', 'Nothing here yet.' ),
			'newer'     => array( 'Newer posts', 'Newer' ),
			'older'     => array( 'Older posts', 'Older' ),
			'not_found' => array( '404 heading', 'Page not found' ),
			'home'      => array( '404 button', 'Back to home' ),
			'privacy'   => array( 'Privacy link', 'Privacy' ),
		),
	),
);
