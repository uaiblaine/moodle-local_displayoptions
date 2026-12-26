<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Strings for local_displayoptions.
 *
 * @package    local_displayoptions
 * @copyright  2026 Anderson Blaine
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['answeredkeep'] = 'Estas opções ficam guardadas neste aparelho por {$a} dias a partir da última visita.';
$string['answerednowaccount'] = 'Este aparelho não guarda nada. As opções continuam na sua conta.';
$string['answerednowvisitor'] = 'Estas opções terminam quando você fechar o navegador.';
$string['boxclearerletters'] = 'Letras fáceis de diferenciar';
$string['boxclearerlettersinfo'] = 'O i maiúsculo e o L minúsculo não se confundem';
$string['boxhighcontrast'] = 'Alto contraste';
$string['boxhighcontrastinfo'] = 'Texto claro em fundo preto';
$string['boxlargertext'] = 'Texto maior';
$string['boxlargertextinfo'] = 'Cerca de um terço maior';
$string['boxlessmovement'] = 'Menos movimento';
$string['boxlessmovementinfo'] = 'Reduz as animações da página';
$string['changeoptions'] = 'Mudar as opções';
$string['copiedatlogin'] = 'As opções de acessibilidade em uso aqui antes de você entrar agora estão na sua conta.';
$string['deleteall'] = 'Apagar tudo';
$string['deletedall'] = 'Tudo o que estava guardado foi apagado';
$string['devicekept'] = 'Este aparelho também guarda uma cópia, para que as páginas fiquem assim antes de você entrar. A cópia dura {$a} dias a partir da sua última visita.';
$string['devicenotkept'] = 'Este aparelho não guarda uma cópia das suas opções, e por isso elas não valem antes de você entrar.';
$string['dismiss'] = 'Dispensar';
$string['engineunavailable'] = 'Nenhuma opção de acessibilidade está disponível neste site no momento.';
$string['entry'] = 'Acessibilidade';
$string['forgotten'] = 'Este aparelho não guarda mais as suas opções';
$string['keep'] = 'Manter';
$string['keepondevice'] = 'Manter neste aparelho';
$string['keepquestion'] = 'Manter estas opções de acessibilidade neste aparelho?';
$string['keepquestionaccount'] = 'Elas estão na sua conta. Mantidas aqui, também valem antes de você entrar, por {$a} dias a partir da sua última visita. Em um computador que outras pessoas usam, escolha "Só agora".';
$string['keepquestionvisitor'] = 'Mantidas aqui, elas valem para todas as pessoas que abrirem este site neste navegador, por {$a} dias a partir da última visita. Em um computador que outras pessoas usam, escolha "Só agora".';
$string['keptasked'] = 'Sua conta também guarda um registro de que perguntamos uma vez como as páginas devem aparecer. O registro não diz o que você respondeu. "Apagar tudo" não o remove, para que a pergunta não volte.';
$string['keptheading'] = 'O que fica guardado';
$string['keptinaccount'] = 'Sua conta guarda as opções que você escolhe e as cores que você cria, e por isso elas aparecem em todos os aparelhos em que você entra. Seu perfil não as mostra a ninguém.';
$string['keptnow'] = 'Este aparelho agora guarda as suas opções';
$string['keptuntiloff'] = 'Desligar todas as apaga.';
$string['onlynow'] = 'Só agora';
$string['optionson'] = '{$a} opções estão ligadas';
$string['optionsonnone'] = 'Nenhuma opção está ligada';
$string['optionsonnoneinfo'] = 'As páginas aparecem do jeito que este site define.';
$string['optionsonone'] = 'Uma opção está ligada';
$string['pluginname'] = 'Opções de exibição';
$string['preferencespage'] = 'Opções de acessibilidade';
$string['privacy:metadata:cookie'] = 'Cookies no navegador de quem usa opções de acessibilidade. Eles não são armazenados no servidor.';
$string['privacy:metadata:cookie:kept'] = 'Quando a pessoa pede para manter as opções no aparelho: uma marca que reconhece a mesma conta no próximo login e não mostra de quem ela é.';
$string['privacy:metadata:cookie:options'] = 'As próprias opções, no cookie do plugin que as oferece.';
$string['privacy:metadata:cookie:visit'] = 'Até o navegador fechar: quais opções foram alteradas e a resposta sobre mantê-las.';
$string['privacy:metadata:preference:asked'] = 'Que a pergunta sobre como as páginas devem aparecer foi mostrada à pessoa. Não diz se ela respondeu, nem o quê. Permanece quando a pessoa apaga as opções, para que a pergunta não volte.';
$string['privacy:metadata:preference:tab'] = 'Onde a pessoa colocou o botão na borda da página e se ela o escondeu.';
$string['question'] = 'Perguntar como as páginas devem aparecer';
$string['question_desc'] = 'Uma pergunta opcional sobre texto maior, alto contraste, letras fáceis de diferenciar e menos movimento, feita uma única vez. O que a pessoa escolher vira uma opção de acessibilidade da conta, que ela pode mudar ou apagar quando quiser.

* **Desligada**: ninguém recebe a pergunta.
* **Depois do cadastro**: a pergunta tem uma página própria, logo depois de a conta ser criada e antes de a pessoa seguir. Só os cadastros feitos no plugin auth_loginsteps têm essa página.
* **Também na primeira página, para contas criadas a partir de agora**: como acima, e quem cria a conta de outro jeito, ou não passou por aquela página, vê um aviso no Painel, em Meus cursos, na página inicial, em uma categoria ou em um curso, o que abrir primeiro. "A partir de agora" é o momento em que você salva este valor.
* **Também na primeira página, para todas as pessoas**: como acima, e também para as contas que já existem. No dia em que você salvar, cada pessoa passa a ver o aviso, uma vez.

O aviso não aparece para quem já abriu as opções ou mudou alguma.

Uma opção como alto contraste pode sugerir uma condição de saúde. Antes de ligar, mostre isto a quem responde pelos dados pessoais na sua instituição e confira o que diz o seu aviso de privacidade. O README deste plugin lista o que é armazenado e quem pode ler.';
$string['questionafterregistration'] = 'Depois do cadastro';
$string['questionall'] = 'Ver todas as opções';
$string['questioneverybody'] = 'Também na primeira página, para todas as pessoas';
$string['questionheading'] = 'Quer ajustar a aparência das páginas?';
$string['questionkept'] = 'Opcional. Não perguntamos o motivo, e o seu perfil não mostra isso a ninguém. O que você marcar fica guardado na sua conta. Para apagar: Preferências, Opções de acessibilidade.';
$string['questionlead'] = 'Marque o que ajuda você, ou apenas continue. Dá para mudar quando quiser, no menu do seu perfil.';
$string['questionnewaccounts'] = 'Também na primeira página, para contas criadas a partir de agora';
$string['questionnotice'] = 'Texto maior, mais contraste, menos movimento. Esta pergunta aparece uma vez; as opções continuam no menu do seu perfil.';
$string['questionoff'] = 'Desligada';
$string['questionskip'] = 'Pular';
$string['questionsubtitle'] = 'Uma pergunta opcional';
$string['questiontitle'] = 'Sua conta está pronta';
$string['rowmany'] = '{$a} ligadas';
$string['rowone'] = 'Uma ligada';
$string['seeoptions'] = 'Ver as opções';
$string['showtab'] = 'Mostrar o botão';
$string['stopkeeping'] = 'Parar de manter neste aparelho';
$string['tabdown'] = 'Mover para baixo';
$string['tabhidden'] = 'O botão está escondido, e as suas opções continuam ligadas. Para trazê-lo de volta, abra as suas preferências:';
$string['tabhiddenlink'] = 'Opções de acessibilidade';
$string['tabhide'] = 'Esconder o botão';
$string['tabishidden'] = 'O botão na borda da página está escondido.';
$string['tablabel'] = 'Opções de acessibilidade, {$a} ligadas';
$string['tablabelone'] = 'Opções de acessibilidade, uma ligada';
$string['tabotherside'] = 'Mover para o outro lado';
$string['tabshown'] = 'O botão fica na borda da página enquanto houver uma opção ligada';
$string['tabthis'] = 'Este botão';
$string['tabup'] = 'Mover para cima';
$string['turnalloff'] = 'Desligar todas';
$string['turnedoff'] = 'Todas as opções foram desligadas';
$string['undo'] = 'Desfazer';
