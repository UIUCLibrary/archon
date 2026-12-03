<?php
abstract class ArchonObject
{
   public function callOverridden()
   {
      global $_ARCHON;

      $methodInfo = end($_ARCHON->Callstack);
      $method = $methodInfo->Method;
      $args = func_get_args();
      $MixinClass = prev($methodInfo->Classes);

      $arrStrArgs = array();

      for($i = 0; $i < count($args); $i++)
      {
         $arrStrArgs[] = "\$args[{$i}]";
      }

      // Simulate mixing after.
      if($_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->MixOrder == MIX_AFTER)
      {
         $prevresult = call_user_func_array(array($this, 'callOverridden'), $args);
      }

      eval("\$result = {$MixinClass}::{$method}(" . implode(',', $arrStrArgs) . ");");

      // Simulate mixing before.
      if($_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->MixOrder == MIX_BEFORE)
      {
         $nextresult = call_user_func_array(array($this, 'callOverridden'), $args);
      }

      // Use callback if mixing before and after.
      if(isset($prevresult) && $_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->Callback)
      {
         $Callback = $_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->Callback;

         $result = $Callback($prevresult, $result);
      }
      elseif(isset($nextresult) && $_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->Callback)
      {
         $Callback = $_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->Callback;

         $result = $Callback($result, $nextresult);
      }

      next($methodInfo->Classes);

      return $result;
   }
   Public function bbcode_to_html_original($bbtext){
        $bbtags = array(

            //'[b]' => "<span style='font-weight:bold'>","[\/b]" => "<\/span>",
            //'[i]' => "<span style='font-style:italic'>","[\/i]" => "<\/span>",
            //'[u]' => "<span style='text-decoration:underline'>","[\/u]" => "<\/span>",
            //'[sup]'=> "<span style='vertical-align:super;font-size:.8em'>","[\/sup]"=>"<\/span>",
            //'[sub]'=> "<span style='vertical-align:sub;font-size:.8em'>","[\/sub]"=>"<\/span>",

			'[b]' => "<emph render='bold'>","[\/b]" => "</emph>",
            '[i]' => "<emph render='italic'>","[\/i]" => "</emph>",
            '[u]' => "<emph render='underline'>","[\/u]" => "</emph>",
            '[sup]'=> "<emph render='super'>","[\/sup]"=>"</emph>",
            '[sub]'=> "<emph render='sub'>","[\/sub]"=>"</emph>",

        );

        $bbtext = str_ireplace(array_keys($bbtags), array_values($bbtags), $bbtext);

       $bbextended = array(


           "/\[url=(http:\\\\\/\\\\\/.*?)\](.*?)\[\\\\\/url\]/i" => "<extref href='$1'>$2<\\\\/extref>",
           "/\[url=(mailto:.*?)\](.*?)\[\\\\\/url\]/i" => "<extref='mailto:$1'>$2<\\\\/a>",
           "/\[email=(.*?)\](.*?)\[\\\\\/email\]/i" => "<a href='$1'>$2<\\\\/a>",
           "/\[mail=(.*?)\](.*?)\[\/mail\\\\\]/i" => "<a href='mailto:$1'>$2<\\\\/a>",

        );

        foreach($bbextended as $match=>$replacement){
            //echo $match ."\n";
            $bbtext = preg_replace($match, $replacement, $bbtext);
        }
        return $bbtext;
    }

   /**
    * Convert the BBCode in a single plain (not JSON-encoded) string to EAD markup for ASpace.
    *
    * Each pattern only ever sees one field value, so a tag can never pair with a tag in another
    * field or record. Unmatched markers (e.g. "[i]" used as a page numeral, "[B]" meaning box)
    * are left literal and logged. If the converted result is not well-formed (crossed or
    * unbalanced tags), the original unconverted string is returned and the reason is logged.
    *
    * @param string $bbtext
    * @param string $context Where the string came from (record type, ID, field), used in log messages
    * @return string
    */
   public function bbcode_to_html($bbtext, $context = '')
   {
      if(!is_string($bbtext) || strpos($bbtext, '[') === false)
      {
         return $bbtext;
      }

      // Closing tags carry their type ("</emph#bold>") until validated, so crossed tags such as
      // "[b]x[i]y[/b]z[/i]" can be detected; they are normalised to </emph> / </extref> afterwards.
      $patterns = [
          "/\[i\](.*?)\[\/i\]/is"              => "<emph render='italic'>%1</emph#italic>",
          "/\[b\](.*?)\[\/b\]/is"              => "<emph render='bold'>%1</emph#bold>",
          "/\[u\](.*?)\[\/u\]/is"              => "<emph render='underline'>%1</emph#underline>",
          "/\[sup\](.*?)\[\/sup\]/is"          => "<emph render='super'>%1</emph#super>",
          "/\[sub\](.*?)\[\/sub\]/is"          => "<emph render='sub'>%1</emph#sub>",

         // [url=http://example.com]Text[/url]          => "<extref href='http://example.com'>Text</extref>",
          "/\[url=(https?:\/\/[^\]]+)\](.*?)\[\/url\]/is" => "<extref href='%1'>%2</extref#link>",

         // [url=mailto:someone@example.com]Text[/url]  => "<extref href='mailto:someone@example.com'>Text</extref>",
          "/\[url=mailto:([^\]]+)\](.*?)\[\/url\]/is"     => "<extref href='mailto:%1'>%2</extref#link>",

         // [email=someone@example.com]Label[/email]    => "<extref href='mailto:someone@example.com'>Label</extref>",
          "/\[e?mail=([^\]]+)\](.*?)\[\/e?mail\]/is"      => "<extref href='mailto:%1'>%2</extref#link>",

         //[email]someone@example.com[/email]           => "<extref href='mailto:someone@example.com">someone@example.com</extref>",
          "/\[e?mail\](.*?)\[\/e?mail\]/is"               => "<extref href='mailto:%1'>%1</extref#link>",
      ];

      $converted = $bbtext;
      foreach ($patterns as $pattern => $template) {
         $converted = preg_replace_callback($pattern, function($match) use ($template) {
            $substitutions = [];
            foreach ($match as $index => $value) {
               if ($index === 0) continue; // Skip the full match
               $substitutions["%$index"] = preg_replace('/&(?!amp;)/', '&amp;', $value);
            }
            return strtr($template, $substitutions);
         }, $converted);
      }

      // Any other link (e.g. [url=#_ftn1] footnote jump links, relative paths, ftp://, plain [url]X[/url])
      // can't be used in ASpace, so keep only its text. Each removal is logged so the href can be recovered.
      $removedLinks = [];
      $converted = preg_replace_callback(
         ["/\[url=([^\]]+)\](.*?)\[\/url\]/is", "/\[url\](.*?)\[\/url\]/is"],
         function($match) use (&$removedLinks) {
            $text = isset($match[2]) ? $match[2] : $match[1];
            $removedLinks[] = [$match[1], $text];
            return preg_replace('/&(?!amp;)/', '&amp;', $text);
         }, $converted);

      $where = ($context !== '' ? $context : 'unknown location');

      $problem = $this->findBBCodeMarkupProblem($converted);
      if($problem !== null)
      {
         $this->logBBCodeIssue("Archon BBCode conversion: malformed BBCode in {$where}: {$problem}; "
            . "left the field unconverted (literal BBCode). Excerpt: " . $this->bbcodeExcerpt($bbtext));
         return $bbtext;
      }

      foreach($removedLinks as $link)
      {
         $this->logBBCodeIssue("Archon BBCode conversion: link removed (unsupported href \"{$link[0]}\") in {$where}; "
            . "kept text " . $this->bbcodeExcerpt($link[1], 0));
      }

      $converted = preg_replace(['/<\/emph#\w+>/', '/<\/extref#\w+>/'], ['</emph>', '</extref>'], $converted);

      if(preg_match_all('/\[\/?(?:i|b|u|sup|sub|url|e?mail)(?:=[^\]\s]{0,60}\]?|\])/i', $converted, $leftovers, PREG_OFFSET_CAPTURE))
      {
         $markers = array_unique(array_map(function($m) { return $m[0]; }, $leftovers[0]));
         $this->logBBCodeIssue("Archon BBCode conversion: unmatched BBCode marker(s) " . implode(' ', $markers)
            . " in {$where} left as literal text. Excerpt: " . $this->bbcodeExcerpt($converted, $leftovers[0][0][1]));
      }

      return $converted;
   }

   /**
    * Convert the BBCode in every string value of $data, then JSON-encode it.
    *
    * Conversion is done per value, before encoding, so that BBCode can never be paired across
    * JSON string, field or record boundaries (as happened when the whole encoded batch was converted).
    *
    * @param mixed $data Array of records (keyed by ID, or containing an 'ID' field)
    * @param string $recordType Used in log messages, e.g. 'CollectionContent'
    * @return string
    */
   public function bbcode_json_encode($data, $recordType = 'record')
   {
      if(is_array($data))
      {
         foreach($data as $key => $record)
         {
            $recordID = (is_array($record) && isset($record['ID']) && is_scalar($record['ID'])) ? $record['ID'] : $key;
            $data[$key] = is_array($record)
               ? $this->convertBBCodeRecursive($record, "{$recordType} ID {$recordID}", '')
               : $this->bbcode_to_html($record, "{$recordType} ID {$recordID}");
         }
      }
      else
      {
         $data = $this->bbcode_to_html($data, $recordType);
      }

      // json_encode escapes "/" as "\/"; keep closing tags unescaped as the API has always emitted them.
      return str_replace(['<\/emph>', '<\/extref>'], ['</emph>', '</extref>'], json_encode($data));
   }

   private function convertBBCodeRecursive($value, $recordContext, $fieldPath)
   {
      if(is_array($value))
      {
         foreach($value as $key => $child)
         {
            $value[$key] = $this->convertBBCodeRecursive($child, $recordContext, ($fieldPath === '' ? $key : "{$fieldPath}.{$key}"));
         }
         return $value;
      }

      return $this->bbcode_to_html($value, ($fieldPath === '' ? $recordContext : "{$recordContext}, field {$fieldPath}"));
   }

   /**
    * Check the emph/extref structure of converted text.
    *
    * @param string $markup
    * @return string|null Description of the first problem found, or null if well-formed
    */
   private function findBBCodeMarkupProblem($markup)
   {
      preg_match_all('/<(\/?)(emph|extref)(?:#(\w+))?((?:\s[^>]*)?)>/i', $markup, $tags, PREG_SET_ORDER);

      $stack = [];
      foreach($tags as $tag)
      {
         $element = strtolower($tag[2]);
         if($tag[1] === '')
         {
            $type = 'link';
            if($element == 'emph')
            {
               $type = preg_match("/render\s*=\s*['\"]?(\w+)/i", $tag[4], $render) ? strtolower($render[1]) : '';
            }
            $stack[] = [$element, $type];
            continue;
         }

         $type = isset($tag[3]) && $tag[3] !== '' ? $tag[3] : null;
         $label = $this->bbcodeTagLabel($element, $type);
         if(empty($stack))
         {
            return "stray closing tag for {$label} with no matching opening tag";
         }
         list($openElement, $openType) = array_pop($stack);
         if($openElement !== $element || ($type !== null && $openType !== $type))
         {
            return "tags overlap: {$label} closes while " . $this->bbcodeTagLabel($openElement, $openType) . " is still open";
         }
      }

      if(!empty($stack))
      {
         list($openElement, $openType) = array_pop($stack);
         return $this->bbcodeTagLabel($openElement, $openType) . " is left open";
      }

      return null;
   }

   private function bbcodeTagLabel($element, $type)
   {
      $names = ['italic' => '[i]', 'bold' => '[b]', 'underline' => '[u]', 'super' => '[sup]', 'sub' => '[sub]', 'link' => '[url]/[email]'];
      return ($type !== null && isset($names[$type])) ? "{$names[$type]} (<{$element}>)" : "<{$element}>";
   }

   private function bbcodeExcerpt($text, $offset = null)
   {
      if($offset === null)
      {
         $offset = preg_match('/\[\/?(?:i|b|u|sup|sub|url|e?mail)\b/i', $text, $m, PREG_OFFSET_CAPTURE) ? $m[0][1] : 0;
      }
      $start = max(0, $offset - 40);
      $excerpt = substr($text, $start, 120);
      return '"' . ($start > 0 ? '...' : '') . preg_replace('/\s+/', ' ', $excerpt) . (($start + 120) < strlen($text) ? '...' : '') . '"';
   }

   /**
    * Report a BBCode conversion issue. Separate method so tests can capture messages.
    *
    * @param string $message
    */
   protected function logBBCodeIssue($message)
   {
      error_log($message);
   }



   /**
    * getString escapes any special XML characters unless EscapeXML is set to false.
    *
    * @param string $Variable
    * @return string
    */
   public function getString($Variable, $MaxLength = 0, $HTMLLineBreaks = true, $DecodeBB = NULL)
   {
      global $_ARCHON;

      if(!isset($DecodeBB))
      {
         $DecodeBB = $_ARCHON->PublicInterface ? true : false;
      }

      $String = $this->$Variable;

      if($_ARCHON->db->ServerType == 'MSSQL'AND !$_ARCHON->config->DatabaseEncodingUTF8)
      {
         $String = encoding_convert_encoding($String, 'UTF-8', 'ISO-8859-1');
      }

      $String = trim($String);

      if ($MaxLength != 0)
      {
         $String = caplength($String, $MaxLength);
      }

      if(CONFIG_CORE_ESCAPE_XML)
      {
         if($DecodeBB)
         {
            $String = encode($String, ENCODE_BBCODE);
         }
         else
         {
            $String = $HTMLLineBreaks ? ptag(encode($String, ENCODE_HTML)) : encode($String, ENCODE_HTML);
         }
      }


      return $String;
   }




   /**
    * Generic constructor for ArchonObjects
    *
    * If an integer is passed in, object will be constructed with the integer in its ID field.
    *
    * If an array if passed in, object will be constructed by filling in instance variables
    * with values from the array where the instance variable name and array key match.
    *
    * Lowercase versions of instance variable names will be references to uppercase versions.
    *
    * @param mixed $ID_or_Row
    */
   public function __construct($ID_or_Row = 0)
   {
      global $_ARCHON;

      //echo("Constructing " . get_class($this) . "<br>\n");

      if(!$_ARCHON->Includes[get_class($this)]->Constructed)
      {
         $_ARCHON->Includes[get_class($this)]->Constructed = true;

         if(!empty($_ARCHON->Includes[get_class($this)]->FilesAndMixinClassNames))
         {
            foreach($_ARCHON->Includes[get_class($this)]->FilesAndMixinClassNames as $FileOrMixinClassName)
            {
               if($FileOrMixinClassName->FileName)
               {

                  $cwd = getcwd();
                  chdir($FileOrMixinClassName->FileDirectory);
                  require_once($FileOrMixinClassName->FileName);
                  chdir($cwd);
               }
               else
               {
                  $_ARCHON->mixClasses(get_class($this), $FileOrMixinClassName->MixinClassName);
               }
            }
         }
      }

      $isRow = is_array($ID_or_Row);

      if($isRow)
      {
         $ID_or_Row = array_change_key_case($ID_or_Row);
      }
      else
      {
         $this->ID = $ID_or_Row;
      }

      if(!empty($_ARCHON->Mixins[get_class($this)]->Variables))
      {
         foreach($_ARCHON->Mixins[get_class($this)]->Variables as $VariableName => $DefaultValue)
         {
            if($isRow && isset($ID_or_Row[strtolower($VariableName)]))
            {
               $this->$VariableName = $ID_or_Row[strtolower($VariableName)];
            }
            elseif(encoding_strtoupper($VariableName) != 'ID' && !isset($this->$VariableName))
            {
               $this->$VariableName = $DefaultValue;
            }
         }
      }

      if(!empty($_ARCHON->Mixins[get_class($this)]->Methods['construct']->Classes))
      {
         $this->__call('construct', $ID_or_Row);
      }
   }





   /**
    * Calls all mixed in functions for ArchonObject
    *
    * @param string $method
    * @param mixed[] $args
    * @return mixed
    */
   public function __call($method, $args)
   {
      global $_ARCHON;

      $args = is_array($args) ? $args : array($args);

      if(!empty($_ARCHON->Mixins[get_class($this)]->Methods[$method]->Classes))
      {
         isset($stackmember) or
            $stackmember = new stdClass();
         $stackmember->Method = $method;
         $stackmember->Classes = $_ARCHON->Mixins[get_class($this)]->Methods[$method]->Classes;
         $_ARCHON->Callstack[] = $stackmember;
         $MixinClass = end(end($_ARCHON->Callstack)->Classes);

         $arrStrArgs = array();

         for($i = 0; $i < count($args); $i++)
         {
            $arrStrArgs[] = "\$args[{$i}]";
         }

         // Simulate mixing after.
         if($_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->MixOrder == MIX_AFTER)
         {
            $prevresult = call_user_func_array(array($this, 'callOverridden'), $args);
         }

         eval("\$result = {$MixinClass}::{$method}(" . implode(',', $arrStrArgs) . ");");
         //$result = call_user_func_array(array(($MixinClass) $this, $method), $args);

         // Simulate mixing before.
         if($_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->MixOrder == MIX_BEFORE)
         {
            $nextresult = call_user_func_array(array($this, 'callOverridden'), $args);
         }

         // Use callback if mixing before and after.
         if(isset($prevresult) && $_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->Callback)
         {
            $Callback = $_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->Callback;

            $result = $Callback($prevresult, $result);
         }
         elseif(isset($nextresult) && $_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->Callback)
         {
            $Callback = $_ARCHON->Mixins[get_class($this)]->Methods[$method]->Parameters[$MixinClass]->Callback;

            $result = $Callback($result, $nextresult);
         }

         array_pop($_ARCHON->Callstack);

         return $result;
      }
      else
      {
         $backtrace = debug_backtrace();
         $message =
            'Warning: Call to undefined function ' . get_class($this) . '::' . $method .
            ' in ' . $backtrace[1]['file'] . ' on line ' . $backtrace[1]['line'];
         error_log($message);
         return NULL;
      }
   }





   /**
    * Returns ArchonObject as a string
    *
    * @return string
    */
   public function __toString()
   {
      global $_ARCHON;

      if($_ARCHON->methodExists($this, 'toString'))
      {
         return $this->toString();
      }
      else
      {
         return get_class($this);
      }
   }
}
?>
