<?php
/**
 * Story Item Block Parser
 *
 * @package PRC\Platform\Blocks
 */

namespace PRC\Platform\Blocks;

use WP_Block_Parser;

/**
 * Block parser that returns the blocks Story_Item already parsed for the same document.
 *
 * Story_Item parses post content at the_content priority 8 to batch its cache
 * reads. do_blocks() parses the same string again at priority 9. This parser
 * serves that second call from the first result. Any other document goes to
 * the core parser.
 */
class Story_Item_Block_Parser extends WP_Block_Parser {
	/**
	 * Parse a document, reusing the Story_Item handoff when the document matches.
	 *
	 * @param string $document Input document being parsed.
	 * @return array[]
	 */
	public function parse( $document ) {
		$blocks = Story_Item::take_parsed_blocks( $document );
		if ( null !== $blocks ) {
			return $blocks;
		}
		return parent::parse( $document );
	}
}
