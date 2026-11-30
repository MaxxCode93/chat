function datetime() {
    var ttim = new Date();
    var mins = ttim.getMinutes();
    var ho = ttim.getHours();
    if (ho > 12) {
        ho = ho - 12;
    }
    return ho + ":" + ((mins >= 10) ? mins : '0' + mins);
}

function _ce(w,a) { 
       a = _dc(a);
        return a.createElement(w);
}

function _dc(w) { 
         return (w != null) ? w : document;
}

var cfv=0;

function op_noti(nick, thumb, mess) {  
    var d = cfv++;
    var tim = datetime();
    var tt = _ce('div');
    var tim2 = now();
    var nf = '<table id="ntc' + d + '" class="ntc" time=' + tim2 + ' style="background:url(cc_recursos/mess.jpg);z-index:257;width:100%;margin-bottom:3px;border-radius:4px;"><td valign="top"><img onclick="look(\'' + thumb + '\',\'' + nick + '\')" style=\"cursor:pointer;\" title="Ver Foto" src="src?id=0/' + thumb + '" width="46" height="46"></td><td align="center" onclick="clicknotif(\'' + d + '\');"><span id="q_call" style="color:white;font-size:9px;">' + mess + '</span><br>&nbsp;&nbsp;<span style="font-size:12px;" id="mns" title=' + tim + '><a style="color:white;font-weight:bold;">' + nick + '</a></span><br></td></table>'
    $(tt).html(nf);
    $('#call').append(tt);
    var x = $('#user-list').width() - 8;
    y = $('#user-list').width();
    $('#call').css({
        'width': x,
        'margin-left': -y
    }).show();
}

function clicknotif(w) {
    $('#ntc' + w).remove();
}