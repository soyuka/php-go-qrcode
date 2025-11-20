#include <php.h>
#include <Zend/zend_API.h>
#include <Zend/zend_hash.h>
#include <Zend/zend_types.h>
#include <stddef.h>

#include "qrcode.h"
#include "qrcode_arginfo.h"
#include "_cgo_export.h"


PHP_MINIT_FUNCTION(qrcode) {
    
    return SUCCESS;
}

zend_module_entry qrcode_module_entry = {STANDARD_MODULE_HEADER,
                                         "qrcode",
                                         ext_functions,             /* Functions */
                                         PHP_MINIT(qrcode),  /* MINIT */
                                         NULL,                      /* MSHUTDOWN */
                                         NULL,                      /* RINIT */
                                         NULL,                      /* RSHUTDOWN */
                                         NULL,                      /* MINFO */
                                         "1.0.0",                   /* Version */
                                         STANDARD_MODULE_PROPERTIES};
PHP_FUNCTION(gen_qrcode)
{
    zend_string *text = NULL;
    zval *options = NULL;
    ZEND_PARSE_PARAMETERS_START(1, 2)
        Z_PARAM_STR(text)
        Z_PARAM_OPTIONAL
        Z_PARAM_ARRAY(options)
    ZEND_PARSE_PARAMETERS_END();
    zend_string *result = gen_qrcode(text, options);
    if (result) {
        RETURN_STR(result);
    }

	RETURN_EMPTY_STRING();
}

