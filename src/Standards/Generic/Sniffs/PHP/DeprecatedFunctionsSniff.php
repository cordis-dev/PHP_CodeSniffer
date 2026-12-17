<?php
/**
 * Discourages the use of deprecated PHP functions.
 *
 * @author    Sebastian Bergmann <sb@sebastian-bergmann.de>
 * @author    Greg Sherwood <gsherwood@squiz.net>
 * @copyright 2006-2015 Squiz Pty Ltd (ABN 77 084 670 600)
 * @license   https://github.com/PHPCSStandards/PHP_CodeSniffer/blob/HEAD/licence.txt BSD Licence
 */

namespace PHP_CodeSniffer\Standards\Generic\Sniffs\PHP;

use PHP_CodeSniffer\Files\File;
use PHP_CodeSniffer\Util\Tokens;
use ReflectionFunction;

class DeprecatedFunctionsSniff extends ForbiddenFunctionsSniff
{

    /**
     * A list of forbidden functions with their alternatives.
     *
     * The value is NULL if no alternative exists. IE, the
     * function should just not be used.
     *
     * @var array<string, string|null>
     */
    public $forbiddenFunctions = [];

    /**
     * Deprecated functions that reflection cannot list: PHP 8 removed them, or their extension is not loaded.
     *
     * @var string[]
     */
    private $unlistedFunctions = [
        'convert_cyr_string',
        'create_function',
        'each',
        'enchant_broker_free',
        'enchant_broker_free_dict',
        'enchant_broker_get_dict_path',
        'enchant_broker_set_dict_path',
        'enchant_dict_add_to_personal',
        'enchant_dict_is_in_session',
        'ezmlm_hash',
        'fgetss',
        'finfo_close',
        'get_magic_quotes_gpc',
        'get_magic_quotes_runtime',
        'gmp_random',
        'gzgetss',
        'hebrevc',
        'image2wbmp',
        'imagedestroy',
        'imap_header',
        'is_real',
        'jpeg2wbmp',
        'ldap_control_paged_result',
        'ldap_control_paged_result_response',
        'ldap_sort',
        'mbereg',
        'mbereg_match',
        'mbereg_replace',
        'mbereg_search',
        'mbereg_search_getpos',
        'mbereg_search_getregs',
        'mbereg_search_init',
        'mbereg_search_pos',
        'mbereg_search_regs',
        'mbereg_search_setpos',
        'mberegi',
        'mberegi_replace',
        'mbregex_encoding',
        'mbsplit',
        'mhash',
        'mhash_count',
        'mhash_get_block_size',
        'mhash_get_hash_name',
        'mhash_keygen_s2k',
        'money_format',
        'mysqli_execute',
        'mysqli_kill',
        'mysqli_ping',
        'mysqli_refresh',
        'oci_internal_debug',
        'ociinternaldebug',
        'odbc_result_all',
        'pg_clientencoding',
        'pg_cmdtuples',
        'pg_errormessage',
        'pg_fieldisnull',
        'pg_fieldname',
        'pg_fieldnum',
        'pg_fieldprtlen',
        'pg_fieldsize',
        'pg_fieldtype',
        'pg_freeresult',
        'pg_getlastoid',
        'pg_loclose',
        'pg_locreate',
        'pg_loexport',
        'pg_loimport',
        'pg_loopen',
        'pg_loread',
        'pg_loreadall',
        'pg_lounlink',
        'pg_lowrite',
        'pg_numfields',
        'pg_numrows',
        'pg_result',
        'pg_setclientencoding',
        'png2wbmp',
        'read_exif_data',
        'restore_include_path',
        'shmop_close',
    ];


    /**
     * Constructor.
     *
     * Uses the Reflection API to get a list of deprecated functions.
     */
    public function __construct()
    {
        $functions = get_defined_functions();

        foreach ($functions['internal'] as $functionName) {
            $function = new ReflectionFunction($functionName);

            if ($function->isDeprecated() === true) {
                $this->forbiddenFunctions[$functionName] = null;
            }
        }

        $this->forbiddenFunctions += array_fill_keys($this->unlistedFunctions, null);

    }//end __construct()


    /**
     * Generates the error or warning for this sniff.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the forbidden function
     *                                               in the token array.
     * @param string                      $function  The name of the forbidden function.
     * @param string|null                 $pattern   The pattern used for the match.
     *
     * @return void
     */
    protected function addError($phpcsFile, $stackPtr, $function, $pattern=null)
    {
        if ($this->isImportedFunction($phpcsFile, $stackPtr) === true) {
            return;
        }

        $data  = [$function];
        $error = 'Function %s() has been deprecated';
        $type  = 'Deprecated';

        if ($this->error === true) {
            $phpcsFile->addError($error, $stackPtr, $type, $data);
        } else {
            $phpcsFile->addWarning($error, $stackPtr, $type, $data);
        }

    }//end addError()


    /**
     * Checks if a function call refers to a namespaced function imported with `use function`.
     *
     * @param \PHP_CodeSniffer\Files\File $phpcsFile The file being scanned.
     * @param int                         $stackPtr  The position of the function name in the token array.
     *
     * @return bool
     */
    private function isImportedFunction(File $phpcsFile, $stackPtr)
    {
        $tokens = $phpcsFile->getTokens();
        $prev   = $phpcsFile->findPrevious(Tokens::$emptyTokens, ($stackPtr - 1), null, true);
        if ($tokens[$prev]['code'] === T_NS_SEPARATOR) {
            // Fully qualified calls ignore imports.
            return false;
        }

        $functionName = strtolower($tokens[$stackPtr]['content']);

        $use = $phpcsFile->findNext(T_USE, 0);
        while ($use !== false) {
            $keyword = $phpcsFile->findNext(Tokens::$emptyTokens, ($use + 1), null, true);
            if ($keyword !== false && strtolower($tokens[$keyword]['content']) === 'function') {
                $end = $phpcsFile->findNext(T_SEMICOLON, ($keyword + 1));
                for ($i = ($keyword + 1); $i < $end; $i++) {
                    if ($tokens[$i]['code'] !== T_STRING || strtolower($tokens[$i]['content']) !== $functionName) {
                        continue;
                    }

                    // The imported name is the last part of each import. A lone "use function name;" is the PHP function.
                    $before = $phpcsFile->findPrevious(Tokens::$emptyTokens, ($i - 1), null, true);
                    $after  = $phpcsFile->findNext(Tokens::$emptyTokens, ($i + 1), null, true);
                    if ($before !== $keyword
                        && in_array($tokens[$after]['code'], [T_COMMA, T_SEMICOLON, T_CLOSE_USE_GROUP], true) === true
                    ) {
                        return true;
                    }
                }
            }//end if

            $use = $phpcsFile->findNext(T_USE, ($use + 1));
        }//end while

        return false;

    }//end isImportedFunction()


}//end class
